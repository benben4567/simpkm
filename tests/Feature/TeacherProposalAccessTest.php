<?php

namespace Tests\Feature;

use App\Jobs\UploadReview;
use App\Models\Major;
use App\Models\Period;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeacherProposalAccessTest extends TestCase
{
    use RefreshDatabase;

    private $proposal;
    private $pembimbing;
    private $reviewer;
    private $orang;
    private $tempDir;
    private $tempBefore = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        Bus::fake([UploadReview::class]);

        // reviewerAcc/reviewerStore memindahkan file ke folder temp asli; catat isinya untuk dibersihkan
        $this->tempDir = storage_path('app/temp_proposal_review');
        $this->tempBefore = is_dir($this->tempDir) ? scandir($this->tempDir) : [];

        foreach (['admin', 'student', 'teacher'] as $r) {
            Role::create(['name' => $r]);
        }
        $major = Major::forceCreate(['kode_prodi' => '14401', 'jenjang' => 'S1', 'nama' => 'Keperawatan']);
        $period = Period::create(['tahun' => 2026, 'status' => 'aktif', 'pendaftaran' => 'buka']);
        $this->proposal = Proposal::create(['period_id' => $period->id, 'skema' => 'PKM-K', 'judul' => 'Uji', 'status' => 'proses']);

        $this->pembimbing = $this->makeTeacher('t1', $major);
        $this->reviewer = $this->makeTeacher('t2', $major);
        $this->orang = $this->makeTeacher('t3', $major);

        $ketua = User::create(['username' => '1001', 'name' => 'Ketua', 'email' => 'k@mail.com', 'password' => 'x', 'status' => 'aktif']);
        $ketua->assignRole('student');
        $ketua->student()->create(['nim' => '1001', 'nama' => 'Ketua', 'major_id' => $major->id]);
        $this->proposal->students()->attach($ketua->student->id, ['jabatan' => 'Ketua']);

        // data production memakai 'Reviewer' (R besar)
        $this->proposal->teachers()->attach($this->pembimbing->teacher->id, ['jabatan' => 'Pembimbing']);
        $this->proposal->teachers()->attach($this->reviewer->teacher->id, ['jabatan' => 'Reviewer']);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            foreach (array_diff(scandir($this->tempDir), $this->tempBefore) as $f) {
                @unlink($this->tempDir . '/' . $f);
            }
        }
        parent::tearDown();
    }

    private function makeTeacher($username, $major)
    {
        $user = User::create(['username' => $username, 'name' => "Dosen $username", 'email' => "$username@mail.com",
            'password' => 'x', 'status' => 'aktif', 'email_verified_at' => now()]);
        $user->assignRole('teacher');
        $user->teacher()->create(['major_id' => $major->id, 'nama' => "Dosen $username", 'nidn' => $username]);
        return $user;
    }

    private function acc($as)
    {
        return $this->actingAs($as)->postJson('/teacher/review-acc', [
            'id_proposal' => $this->proposal->id, 'acc' => '1', 'deskripsi' => 'ok',
            'file' => UploadedFile::fake()->create('acc.pdf', 10, 'application/pdf'),
        ]);
    }

    public function test_dosen_tidak_terkait_ditolak()
    {
        $id = $this->proposal->id;
        $review = Review::forceCreate(['proposal_id' => $id, 'user_id' => $this->reviewer->id, 'type' => 'teacher', 'file' => 'x.pdf']);

        $this->actingAs($this->orang)->getJson("/teacher/usulan/show/$id", ['X-Requested-With' => 'XMLHttpRequest'])->assertNotFound();
        $this->actingAs($this->orang)->get("/teacher/review/show/$id")->assertNotFound();
        $this->actingAs($this->orang)->get("/teacher/usulan/download/form?id=$id")->assertNotFound();
        $this->actingAs($this->orang)->get("/teacher/usulan/download/berita?id=$id")->assertNotFound();
        $this->actingAs($this->orang)->get("/teacher/usulan/download/proposal?id={$review->id}")->assertNotFound();
        $this->acc($this->orang)->assertStatus(403);
        $this->actingAs($this->orang)->postJson('/teacher/review', [
            'id_proposal' => $id, 'deskripsi' => 'x', 'file' => UploadedFile::fake()->create('r.pdf', 10, 'application/pdf'),
        ])->assertStatus(403);

        Bus::assertNotDispatched(UploadReview::class);
    }

    public function test_pembimbing_bisa_lihat_tapi_tidak_bisa_acc()
    {
        $id = $this->proposal->id;
        $this->actingAs($this->pembimbing)->getJson("/teacher/usulan/show/$id", ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJson(['success' => true]);
        $this->actingAs($this->pembimbing)->get("/teacher/review/show/$id")->assertOk();
        $this->actingAs($this->pembimbing)->get("/teacher/usulan/download/form?id=$id")->assertNotFound();
        $this->acc($this->pembimbing)->assertStatus(403);
        Bus::assertNotDispatched(UploadReview::class);
    }

    public function test_reviewer_bisa_acc_sekali_dan_hanya_pdf()
    {
        $this->actingAs($this->reviewer)->postJson('/teacher/review-acc', [
            'id_proposal' => $this->proposal->id, 'acc' => '1',
            'file' => UploadedFile::fake()->create('acc.exe', 10, 'application/octet-stream'),
        ])->assertStatus(422);

        $this->acc($this->reviewer)->assertStatus(201);
        Bus::assertDispatched(UploadReview::class);

        $this->proposal->update(['status' => 'selesai']);
        $this->acc($this->reviewer)->assertStatus(409);
    }

    public function test_review_memakai_periode_milik_proposal()
    {
        Period::create(['tahun' => 2020, 'status' => 'nonaktif', 'pendaftaran' => 'tutup']);
        $this->actingAs($this->reviewer)->get('/teacher/review/show/' . $this->proposal->id)
            ->assertViewHas('periode', function ($p) {
                return $p->id === $this->proposal->period_id;
            });
    }

    public function test_dosen_tidak_bisa_ubah_profil_dosen_lain()
    {
        $korban = $this->orang->teacher;
        $this->actingAs($this->reviewer)->putJson('/teacher/profile', [
            'id' => $korban->id, 'name' => 'dibajak', 'major' => $korban->major_id,
            'tempat' => 'X', 'tgl' => '1990-01-01', 'jk' => 'laki', 'no_hp' => '081234567890',
        ])->assertOk();

        $this->assertSame('Dosen T3', $korban->fresh()->nama);
        $this->assertSame('Dibajak', $this->reviewer->teacher->fresh()->nama);
    }

    public function test_api_users_dihapus_dan_user_tanpa_role_403()
    {
        $this->getJson('/api/users/student')->assertNotFound();

        $tanpaRole = User::create(['username' => 'x', 'name' => 'X', 'email' => 'x@mail.com', 'password' => 'x', 'status' => 'aktif']);
        $this->actingAs($tanpaRole)->get('/home')->assertForbidden();
        $this->actingAs($tanpaRole)->get('/teacher/usulan')->assertForbidden();
        $this->actingAs($tanpaRole)->get('/admin/periode')->assertForbidden();
    }
}
