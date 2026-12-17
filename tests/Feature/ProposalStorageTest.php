<?php

namespace Tests\Feature;

use App\Helpers\CloudStorage;
use App\Models\Major;
use App\Models\Period;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProposalStorageTest extends TestCase
{
    use RefreshDatabase;

    private $period;
    private $proposal;
    private $ketua;
    private $admin;
    private $dosen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        Storage::fake('s3'); // disk cloud default = s3; tidak menyentuh bucket asli

        foreach (['admin', 'student', 'teacher'] as $r) {
            Role::create(['name' => $r]);
        }
        $major = Major::forceCreate(['kode_prodi' => '14401', 'jenjang' => 'S1', 'nama' => 'Keperawatan']);
        $this->period = Period::create(['tahun' => 2026, 'status' => 'aktif', 'pendaftaran' => 'buka']);
        $this->proposal = Proposal::create(['period_id' => $this->period->id, 'skema' => 'PKM-K', 'judul' => 'Uji Coba Judul', 'status' => 'kompilasi']);

        $this->ketua = $this->user('1001', 'student');
        $this->ketua->student()->create(['nim' => '1001', 'nama' => 'Ketua', 'major_id' => $major->id]);
        $this->proposal->students()->attach($this->ketua->student->id, ['jabatan' => 'Ketua']);

        $this->dosen = $this->user('d1', 'teacher');
        $this->admin = $this->user('admin', 'admin');
    }

    private function user($username, $role)
    {
        $u = User::create(['username' => $username, 'name' => $username, 'email' => "$username@mail.com",
            'password' => 'x', 'status' => 'aktif', 'email_verified_at' => now()]);
        $u->assignRole($role);
        return $u;
    }

    private function pdf($name = 'f.pdf', $isi = '%PDF-1.4 isi')
    {
        return UploadedFile::fake()->createWithContent($name, $isi);
    }

    private function review($attrs)
    {
        return Review::forceCreate(array_merge(['proposal_id' => $this->proposal->id, 'user_id' => $this->ketua->id, 'type' => 'student'], $attrs));
    }

    public function test_upload_objek_file_tersimpan_di_path_yang_dikembalikan_dan_private()
    {
        $res = CloudStorage::upload('2026/proposal', $this->pdf('x.pdf', 'ISI-ASLI'), 'nama');

        $this->assertTrue($res['status']);
        $this->assertSame('simpkm/2026/proposal/nama.pdf', $res['path']);
        $this->assertSame('ISI-ASLI', Storage::disk('s3')->get($res['path']));
        $this->assertSame('private', Storage::disk('s3')->getVisibility($res['path']));
    }

    public function test_delete_file_tidak_menambah_prefix_dua_kali()
    {
        Storage::disk('s3')->put('simpkm/2026/proposal/a.pdf', 'x');
        CloudStorage::deleteFile('simpkm/2026/proposal/a.pdf');
        Storage::disk('s3')->assertMissing('simpkm/2026/proposal/a.pdf');
    }

    public function test_ganti_file_hanya_mengubah_review_awal_dan_hapus_file_lama()
    {
        Storage::disk('s3')->put('simpkm/2026/proposal/lama.pdf', 'lama');
        Storage::disk('s3')->put('simpkm/2026/review/dosen.pdf', 'dosen');
        $awal = $this->review(['description' => 'Usulan Proposal Awal', 'file_path' => 'simpkm/2026/proposal/lama.pdf', 'created_at' => now()->subDay()]);
        $dosen = $this->review(['user_id' => $this->dosen->id, 'type' => 'teacher', 'file_path' => 'simpkm/2026/review/dosen.pdf']);
        $this->proposal->update(['file_path' => 'simpkm/2026/proposal/lama.pdf']);

        $this->actingAs($this->ketua)->put('/student/usulan/update', [
            'id' => $this->proposal->id, 'judul' => 'Judul Baru', 'file' => $this->pdf('baru.pdf', 'BARU'),
        ])->assertRedirect(route('proposal.index'))->assertSessionHas('success');

        $awal->refresh();
        $this->assertNotSame('simpkm/2026/proposal/lama.pdf', $awal->file_path);
        $this->assertSame('BARU', Storage::disk('s3')->get($awal->file_path));
        $this->assertSame($awal->file_path, $this->proposal->fresh()->file_path);
        Storage::disk('s3')->assertMissing('simpkm/2026/proposal/lama.pdf');

        $this->assertSame('simpkm/2026/review/dosen.pdf', $dosen->fresh()->file_path);
        Storage::disk('s3')->assertExists('simpkm/2026/review/dosen.pdf');
        $this->assertCount(1, Storage::disk('s3')->allFiles('simpkm/2026/review')); // tidak upload dobel
    }

    public function test_usulan_yang_sudah_diproses_tidak_bisa_diubah()
    {
        $this->proposal->update(['status' => 'proses']);
        $this->actingAs($this->ketua)->put('/student/usulan/update', [
            'id' => $this->proposal->id, 'judul' => 'X', 'file' => $this->pdf(),
        ])->assertSessionHas('error');
        $this->assertSame('Uji Coba Judul', $this->proposal->fresh()->judul);
    }

    public function test_pengajuan_usulan_baru_tersimpan_lengkap()
    {
        \Illuminate\Support\Facades\DB::table('ref_skema')->insert(['nama' => 'PKM-K', 'kepanjangan' => 'Kewirausahaan', 'is_aktif' => 1]);
        $dosen = $this->dosen->teacher()->create(['nidn' => 'd1', 'nama' => 'Dosen', 'major_id' => $this->ketua->student->major_id]);
        $this->proposal->delete();

        $this->actingAs($this->ketua)->post('/student/usulan/store', [
            'tahun' => 2026, 'skema' => 'PKM-K', 'dosen' => $dosen->id,
            'judul' => 'Aplikasi Kopi: Pemasaran Digital UMKM Malang Raya 2026 Edisi Baru', 'file' => $this->pdf('u.pdf', 'USULAN'),
        ])->assertSessionHas('success');

        $p = Proposal::where('skema', 'PKM-K')->firstOrFail();
        $this->assertSame('kompilasi', $p->status);
        $this->assertSame($this->ketua->student->id, $p->ketua->first()->id);
        $this->assertSame($dosen->id, $p->pembimbing->first()->id);

        $awal = $p->reviews()->first();
        $this->assertMatchesRegularExpression('#^simpkm/2026/proposal/PKM-K_aplikasi-kopi-pemasaran-digital-umkm-malang-raya_\d+\.pdf$#', $awal->file_path);
        $this->assertSame('USULAN', Storage::disk('s3')->get($awal->file_path));
    }

    public function test_upload_gagal_membatalkan_pengajuan()
    {
        $cloud = \Mockery::mock(\Illuminate\Contracts\Filesystem\Cloud::class);
        $cloud->shouldReceive('put')->andReturn(false);
        Storage::shouldReceive('cloud')->andReturn($cloud);

        \Illuminate\Support\Facades\Log::spy();
        $tempDir = storage_path('app/temp_proposal');
        $before = is_dir($tempDir) ? scandir($tempDir) : [];

        \Illuminate\Support\Facades\DB::table('ref_skema')->insert(['nama' => 'PKM-K', 'kepanjangan' => 'Kewirausahaan', 'is_aktif' => 1]);
        $dosen = $this->dosen->teacher()->create(['nidn' => 'd1', 'nama' => 'Dosen', 'major_id' => $this->ketua->student->major_id]);

        $this->actingAs($this->ketua)->post('/student/usulan/store', [
            'tahun' => 2026, 'skema' => 'PKM-K', 'dosen' => $dosen->id, 'judul' => 'Gagal', 'file' => $this->pdf(),
        ])->assertSessionHas('error', function ($msg) {
            return strpos($msg, 'Failed') === false; // detail teknis tidak ditampilkan ke pengguna
        });
        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')->withArgs(function ($m) {
            return strpos($m, 'Failed to upload') !== false; // penyebabnya memang upload
        });

        $this->assertDatabaseMissing('proposals', ['judul' => 'Gagal']);
        $this->assertSame($before, is_dir($tempDir) ? scandir($tempDir) : []); // file temp dibersihkan failed()
    }

    public function test_revisi_mahasiswa_tersimpan_di_s3_dengan_file_path()
    {
        $this->actingAs($this->ketua)->postJson('/student/usulan/review', [
            'id-proposal' => $this->proposal->id, 'deskripsi' => 'revisi', 'file' => $this->pdf('r.pdf', 'REVISI'),
        ])->assertStatus(201);

        $r = $this->proposal->reviews()->latest()->first();
        $this->assertSame('student', $r->type);
        $this->assertStringStartsWith('simpkm/2026/review/', $r->file_path);
        $this->assertSame('REVISI', Storage::disk('s3')->get($r->file_path));
    }

    public function test_acc_admin_berhasil_sekali()
    {
        $this->actingAs($this->admin)->postJson('/admin/usulan/review-acc', [
            'id-proposal' => $this->proposal->id, 'file' => $this->pdf('acc.pdf', 'ACC'),
        ])->assertStatus(201);

        $p = $this->proposal->fresh();
        $this->assertSame('selesai', $p->status);
        $this->assertSame('ACC', Storage::disk('s3')->get($p->file_path));
        $this->assertSame('teacher', $p->reviews()->latest()->first()->type);

        $this->actingAs($this->admin)->postJson('/admin/usulan/review-acc', [
            'id-proposal' => $this->proposal->id, 'file' => $this->pdf(),
        ])->assertStatus(409);
    }

    public function test_hapus_proposal_menghapus_semua_file_review()
    {
        Storage::disk('s3')->put('simpkm/2026/proposal/a.pdf', 'a');
        Storage::disk('s3')->put('simpkm/2026/review/b.pdf', 'b');
        Storage::disk('s3')->put('legacy/c.pdf', 'c');
        $this->review(['file_path' => 'simpkm/2026/proposal/a.pdf']);
        $this->review(['file_path' => 'simpkm/2026/review/b.pdf']);
        $this->review(['file' => 'legacy/c.pdf']);
        $this->review(['file' => '1JPDdriveFolder/driveFileId']); // asal file lama (ID Google Drive) yang tidak ada di S3: dilewati tanpa error

        $this->actingAs($this->ketua)->delete('/student/usulan/delete', ['id' => $this->proposal->id]);

        $this->assertNull(Proposal::find($this->proposal->id));
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    public function test_view_tidak_menautkan_file_url_langsung()
    {
        // File S3 private: link langsung ke file_url ditolak cloudhost (AccessDenied). Unduh harus lewat route (signed URL).
        $files = array_merge(glob(resource_path('views/pages/*/*.blade.php')), glob(resource_path('views/pages/*/*/*.blade.php')));
        foreach ($files as $f) {
            $this->assertDoesNotMatchRegularExpression('/href="\{\{\s*\$[a-z]+->file_url/', file_get_contents($f), $f);
        }
    }

    public function test_admin_unduh_proposal_usulan_lewat_signed_url()
    {
        $t = $this->dosen->teacher()->create(['nidn' => 'd1', 'nama' => 'Dosen', 'major_id' => $this->ketua->student->major_id]);
        $this->proposal->teachers()->attach($t->id, ['jabatan' => 'Pembimbing']);
        $this->proposal->teachers()->attach($t->id, ['jabatan' => 'reviewer']);
        $this->review(['file_path' => 'simpkm/2024/review/legacy/a.pdf', 'file_url' => 'https://bucket/simpkm/2024/review/legacy/a.pdf']);
        $html = $this->actingAs($this->admin)->get('/admin/usulan/review/' . $this->proposal->id)->assertOk()->getContent();

        $this->assertStringNotContainsString('href="https://bucket/', $html);
        $this->assertStringContainsString(route('usulan.download', ['id' => Review::first()->id]), $html);
    }

    public function test_unduh_memilih_review_acc_dan_file_hilang_diberi_pesan()
    {
        $awal = $this->review(['file' => 'awal.pdf', 'created_at' => now()->subDays(2)]);
        $acc = $this->review(['file' => 'acc.pdf', 'acc' => 1, 'type' => 'teacher', 'user_id' => $this->dosen->id, 'created_at' => now()->subDay()]);
        $this->assertSame($acc->id, Review::forDownload($this->proposal->id)->id);
        $this->assertSame($awal->id, Review::forDownload($awal->id)->id);

        Storage::disk('s3')->put('acc.pdf', 'isi');
        $this->actingAs($this->ketua)->get('/student/usulan/download/proposal?id=' . $this->proposal->id)->assertOk();

        // file yang tidak ada di S3
        $this->actingAs($this->ketua)->from('/student/usulan')->get('/student/usulan/download/proposal?id=' . $awal->id)
            ->assertRedirect('/student/usulan')->assertSessionHas('error');
    }

    public function test_notifikasi_email_review_acc_dan_revisi()
    {
        \Illuminate\Support\Facades\Notification::fake();
        $t = $this->dosen->teacher()->create(['nidn' => 'd1', 'nama' => 'Dosen', 'major_id' => $this->ketua->student->major_id]);
        $this->proposal->teachers()->attach($t->id, ['jabatan' => 'reviewer']);
        $anggota = $this->user('1002', 'student');
        $anggota->student()->create(['nim' => '1002', 'nama' => 'Anggota', 'major_id' => $this->ketua->student->major_id]);
        $this->proposal->students()->attach($anggota->student->id, ['jabatan' => 'Anggota']);
        $pending = $this->user('1003', 'student');
        $pending->update(['status' => 'nonaktif']);
        $pending->student()->create(['nim' => '1003', 'nama' => 'Pending', 'major_id' => $this->ketua->student->major_id]);
        $this->proposal->students()->attach($pending->student->id, ['jabatan' => 'Anggota']);

        $sent = fn ($user, $event) => \Illuminate\Support\Facades\Notification::assertSentTo($user, \App\Notifications\ProposalReviewed::class,
            fn ($n) => $n->event === $event && $n->proposal->is($this->proposal));

        $this->actingAs($this->dosen)->postJson('/teacher/review', [
            'id_proposal' => $this->proposal->id, 'deskripsi' => 'perbaiki bab 2', 'file' => $this->pdf(),
        ])->assertStatus(202);
        $sent($this->ketua, 'review');
        $sent($anggota, 'review');
        \Illuminate\Support\Facades\Notification::assertNotSentTo($pending, \App\Notifications\ProposalReviewed::class);

        $this->actingAs($this->ketua)->postJson('/student/usulan/review', [
            'id-proposal' => $this->proposal->id, 'file' => $this->pdf(),
        ])->assertStatus(201);
        $sent($this->dosen, 'revisi');

        $this->actingAs($this->admin)->postJson('/admin/usulan/review-acc', [
            'id-proposal' => $this->proposal->id, 'file' => $this->pdf(),
        ])->assertStatus(201);
        $sent($this->ketua, 'acc');

        $mail = (new \App\Notifications\ProposalReviewed($this->proposal, 'review', 'perbaiki bab 2'))->toMail($this->ketua);
        $this->assertSame('Proposal Anda mendapat review', $mail->subject);
        $this->assertStringContainsString('/student/usulan/review/' . $this->proposal->id, $mail->actionUrl);
        $this->assertStringContainsString('/teacher/review/show/' . $this->proposal->id,
            (new \App\Notifications\ProposalReviewed($this->proposal, 'revisi'))->toMail($this->dosen)->actionUrl);
        // Teks pengguna tidak boleh jadi link/gambar di email.
        $this->proposal->judul = 'Judul [klik](https://evil.test) **tebal**';
        $html = (string) (new \App\Notifications\ProposalReviewed($this->proposal, 'review', '![x](https://evil.test/a.png) _miring_'))
            ->toMail($this->ketua)->render();
        $this->assertStringNotContainsString('evil.test"', $html);
        $this->assertStringNotContainsString('<img src="https://evil', $html);
        $this->assertStringNotContainsString('<strong>tebal', $html);
        $this->assertStringContainsString('[klik](https://evil.test)', $html);
    }
}
