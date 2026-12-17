<?php

namespace Tests\Feature;

use App\Exports\ProposalsExport;
use App\Models\Major;
use App\Models\Period;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BrokenFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $major;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        foreach (['admin', 'student', 'teacher'] as $r) {
            Role::create(['name' => $r]);
        }
        $this->major = Major::forceCreate(['kode_prodi' => '14401', 'jenjang' => 'S1', 'nama' => 'Keperawatan']);
        $this->admin = $this->user('admin', 'admin');
    }

    private function user($username, $role)
    {
        $u = User::create(['username' => $username, 'name' => $username, 'email' => "$username@mail.com",
            'password' => 'x', 'status' => 'aktif', 'email_verified_at' => now()]);
        $u->assignRole($role);
        return $u;
    }

    private function student($nim, $nama = 'Mhs')
    {
        $u = $this->user($nim, 'student');
        $u->student()->create(['nim' => $nim, 'nama' => $nama, 'major_id' => $this->major->id]);
        return $u;
    }

    private function teacher($nidn, $nama)
    {
        $u = $this->user($nidn, 'teacher');
        $u->teacher()->create(['nidn' => $nidn, 'nama' => $nama, 'major_id' => $this->major->id]);
        return $u;
    }

    public function test_form_penilaian_dan_berita_acara_mahasiswa()
    {
        $period = Period::create(['tahun' => 2026, 'status' => 'aktif', 'pendaftaran' => 'buka']);
        $p = Proposal::create(['period_id' => $period->id, 'skema' => 'PKM-K', 'judul' => 'Judul {kurung} \\ miring', 'status' => 'proses']);
        $ketua = $this->student('1001', 'Budi');
        $p->students()->attach($ketua->student->id, ['jabatan' => 'Ketua']);
        $p->teachers()->attach($this->teacher('0701', 'Dr. Pembimbing')->teacher->id, ['jabatan' => 'Pembimbing']);
        // tanpa reviewer: dulu error 500 (relasi reviewer1/reviewer2 tidak ada)

        $form = $this->actingAs($ketua)->get('/student/usulan/download/form?id=' . $p->id)->assertOk();
        $this->assertStringContainsString('application/msword', $form->headers->get('Content-Type'));
        $doc = $form->getContent();
        $this->assertStringContainsString('Budi', $doc);
        $this->assertStringContainsString('S1 Keperawatan', $doc);
        $this->assertStringContainsString('Judul \\{kurung\\} \\\\ miring', $doc); // di-escape untuk RTF
        $this->assertStringNotContainsString('[REVIEWER]', $doc);

        $ba = $this->actingAs($ketua)->get('/student/usulan/download/berita?id=' . $p->id)->assertOk()->getContent();
        $this->assertStringContainsString('2026', $ba);
        $this->assertStringContainsString('Dr. Pembimbing', $ba);
    }

    public function test_export_rekap_tidak_gagal_dan_prodi_terisi()
    {
        $period = Period::create(['tahun' => 2026, 'status' => 'aktif', 'pendaftaran' => 'buka']);
        $lengkap = Proposal::create(['period_id' => $period->id, 'skema' => 'PKM-K', 'judul' => 'A', 'status' => 'proses']);
        $lengkap->students()->attach($this->student('1001', 'Budi')->student->id, ['jabatan' => 'Ketua']);
        Proposal::create(['period_id' => $period->id, 'skema' => 'PKM-R', 'judul' => 'B tanpa ketua', 'status' => 'kompilasi']);

        $export = new ProposalsExport($period->id);
        $rows = $export->query()->get()->map(function ($p) use ($export) {
            return $export->map($p);
        })->keyBy(2);

        $this->assertSame('Budi', $rows['A'][3]);
        $this->assertSame('S1 Keperawatan', $rows['A'][4]);
        $this->assertSame('-', $rows['B tanpa ketua'][3]);

        $this->actingAs($this->admin)->post('/admin/recap/download', ['periode' => 999])->assertSessionHasErrors('periode');
    }

    public function test_validasi_periode_dan_usulan_admin()
    {
        $aktif = Period::create(['tahun' => 2026, 'status' => 'aktif', 'pendaftaran' => 'buka']);
        $lain = Period::create(['tahun' => 2025, 'status' => 'nonaktif', 'pendaftaran' => 'tutup']);

        // periode lain masih aktif: tidak ada yang berubah (dulu pendaftaran tetap ikut diubah)
        $this->actingAs($this->admin)->putJson('/admin/periode/update', ['id' => $lain->id, 'status' => 'aktif', 'pendaftaran' => 'buka'])
            ->assertJson(['success' => false]);
        $this->assertSame('tutup', $lain->fresh()->pendaftaran);
        $this->assertSame('nonaktif', $lain->fresh()->status);

        $this->actingAs($this->admin)->putJson('/admin/periode/update', ['id' => $aktif->id, 'status' => 'aktif', 'pendaftaran' => 'ngawur'])
            ->assertStatus(422);

        $p = Proposal::create(['period_id' => $aktif->id, 'skema' => 'PKM-K', 'judul' => 'A', 'status' => 'proses']);
        $t1 = $this->teacher('0701', 'T1')->teacher;
        $t2 = $this->teacher('0702', 'T2')->teacher;
        $this->actingAs($this->admin)->putJson('/admin/usulan/update', ['id' => $p->id, 'status' => 'lolos', 'pembimbing' => $t1->id, 'reviewer' => $t2->id])
            ->assertStatus(422);
        $this->actingAs($this->admin)->putJson('/admin/usulan/nilai', ['id-proposal' => 'tidak-ada', 'nilai' => 80])->assertStatus(422);
        $this->actingAs($this->admin)->getJson('/admin/usulan/show/tidak-ada', ['X-Requested-With' => 'XMLHttpRequest'])->assertNotFound();
    }

    public function test_halaman_daftar_tanpa_periode_dan_periode_tidak_valid()
    {
        $mhs = $this->student('1001');
        $this->actingAs($mhs)->get('/student/usulan')->assertOk();

        $dosen = $this->teacher('0701', 'T1');
        $this->actingAs($dosen)->get('/teacher/usulan')->assertOk();
        $this->actingAs($dosen)->get('/teacher/review')->assertOk();
        $this->actingAs($dosen)->post('/teacher/print', ['jenis' => 'usulan'])->assertOk();

        Period::create(['tahun' => 2026, 'status' => 'aktif', 'pendaftaran' => 'buka']);
        $this->actingAs($mhs)->get('/student/usulan?periode=999')->assertOk();
        $this->actingAs($dosen)->get('/teacher/usulan?periode=999')->assertOk();
    }

    public function test_skema_tidak_bisa_dipakai_untuk_path_traversal()
    {
        $period = Period::create(['tahun' => 2026, 'status' => 'aktif', 'pendaftaran' => 'buka']);
        $p = Proposal::create(['period_id' => $period->id, 'skema' => '../../config/app', 'judul' => 'X', 'status' => 'proses']);
        $ketua = $this->student('1001');
        $p->students()->attach($ketua->student->id, ['jabatan' => 'Ketua']);

        $res = $this->actingAs($ketua)->from('/student/usulan')->get('/student/usulan/download/form?id=' . $p->id);
        $res->assertRedirect('/student/usulan')->assertSessionHas('error', 'Skema usulan tidak valid.');

        // pengajuan dengan skema di luar ref_skema ditolak
        \Illuminate\Support\Facades\DB::table('ref_skema')->insert(['nama' => 'PKM-K', 'kepanjangan' => 'Kewirausahaan', 'is_aktif' => 1]);
        $this->actingAs($ketua)->post('/student/usulan/store', [
            'tahun' => 2026, 'skema' => '../../x', 'dosen' => 'x', 'judul' => 'X',
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('a.pdf', '%PDF'),
        ])->assertSessionHasErrors(['skema', 'dosen']);
    }

    public function test_backup_download_hanya_nama_file()
    {
        $this->actingAs($this->admin)->get('/admin/monitoring/database/download/..%2F..%2F.env')->assertNotFound();
    }
}
