<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentProposalAccessTest extends TestCase
{
    use RefreshDatabase;

    private $period;
    private $proposal;
    private $ketua;
    private $anggota;
    private $orang;
    private $calon;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        Role::create(['name' => 'student']);

        Period::create(['tahun' => 2024, 'status' => 'nonaktif', 'pendaftaran' => 'tutup', 'id_folder_review' => 'folder-2024']);
        $this->period = Period::create(['tahun' => 2026, 'status' => 'aktif', 'pendaftaran' => 'buka', 'id_folder_review' => 'folder-2026']);
        $this->proposal = Proposal::create(['period_id' => $this->period->id, 'skema' => 'PKM-K', 'judul' => 'Uji', 'status' => 'kompilasi']);

        $this->ketua = $this->makeStudent('1001');
        $this->anggota = $this->makeStudent('1002');
        $this->orang = $this->makeStudent('1003');
        $this->calon = $this->makeStudent('1004');

        $this->proposal->students()->attach($this->ketua->student->id, ['jabatan' => 'Ketua']);
        $this->proposal->students()->attach($this->anggota->student->id, ['jabatan' => 'Anggota']);
    }

    private function makeStudent($nim)
    {
        $user = User::create(['username' => $nim, 'name' => "Mhs $nim", 'email' => "$nim@mail.com",
            'password' => 'x', 'status' => 'aktif', 'email_verified_at' => now()]);
        $user->assignRole('student');
        $user->student()->create(['nim' => $nim, 'nama' => "Mhs $nim"]);
        return $user;
    }

    private function add($as, $studentId)
    {
        return $this->actingAs($as)->post('/student/usulan/member/add', ['proposal' => $this->proposal->id, 'student' => $studentId]);
    }

    private function memberCount()
    {
        return $this->proposal->students()->count();
    }

    public function test_bukan_anggota_tidak_bisa_akses_proposal_orang_lain()
    {
        $id = $this->proposal->id;
        $this->actingAs($this->orang)->get("/student/usulan/show/$id")->assertNotFound();
        $this->actingAs($this->orang)->get("/student/usulan/review/$id")->assertNotFound();
        $this->actingAs($this->orang)->get("/student/usulan/member/$id")->assertNotFound();
        $this->actingAs($this->orang)->get("/student/usulan/download/form?id=$id")->assertNotFound();
        $this->actingAs($this->orang)->put('/student/usulan/update', ['id' => $id, 'judul' => 'Dibajak'])->assertNotFound();
        $this->actingAs($this->orang)->delete('/student/usulan/delete', ['id' => $id])->assertNotFound();

        $this->add($this->orang, $this->calon->student->id)->assertJson(['success' => false]);
        $this->actingAs($this->orang)->post('/student/usulan/member/remove', ['proposal' => $id, 'student' => $this->anggota->student->id])
            ->assertJson(['success' => false]);

        $this->assertSame('Uji', $this->proposal->fresh()->judul);
        $this->assertSame(2, $this->memberCount());
    }

    public function test_anggota_bukan_ketua_tidak_bisa_mengubah()
    {
        $id = $this->proposal->id;
        $this->add($this->anggota, $this->calon->student->id)->assertJson(['success' => false]);
        $this->actingAs($this->anggota)->delete('/student/usulan/delete', ['id' => $id])->assertNotFound();
        $this->actingAs($this->anggota)->get("/student/usulan/edit/$id")->assertNotFound();
        $this->actingAs($this->anggota)->postJson('/student/usulan/review', ['id-proposal' => $id, 'file' => \Illuminate\Http\UploadedFile::fake()->create('r.pdf', 10)])
            ->assertStatus(403);
        $this->assertSame(2, $this->memberCount());
    }

    public function test_ketua_kelola_anggota_saat_pendaftaran_buka()
    {
        $this->add($this->ketua, $this->calon->student->id)->assertJson(['success' => true]);
        $this->assertSame(3, $this->memberCount());

        // tidak bisa tambah dobel atau ID asal
        $this->add($this->ketua, $this->calon->student->id)->assertJson(['success' => false]);
        $this->add($this->ketua, (string) Str::uuid())->assertJson(['success' => false]);

        // ketua tidak bisa menghapus dirinya
        $this->actingAs($this->ketua)->post('/student/usulan/member/remove', ['proposal' => $this->proposal->id, 'student' => $this->ketua->student->id])
            ->assertJson(['success' => false]);

        $this->actingAs($this->ketua)->post('/student/usulan/member/remove', ['proposal' => $this->proposal->id, 'student' => $this->calon->student->id])
            ->assertJson(['success' => true]);
        $this->assertSame(2, $this->memberCount());
    }

    public function test_pendaftaran_tutup_mengunci_anggota_edit_hapus()
    {
        $this->period->update(['pendaftaran' => 'tutup']);
        $id = $this->proposal->id;

        $this->add($this->ketua, $this->calon->student->id)->assertJson(['success' => false]);
        $this->actingAs($this->ketua)->get("/student/usulan/member/$id")->assertRedirect(route('proposal.index'));
        $this->actingAs($this->ketua)->get("/student/usulan/edit/$id")->assertRedirect(route('proposal.index'));
        $this->actingAs($this->ketua)->put('/student/usulan/update', ['id' => $id, 'judul' => 'Baru'])->assertRedirect(route('proposal.index'));
        $this->actingAs($this->ketua)->delete('/student/usulan/delete', ['id' => $id])->assertSessionHas('error');

        $this->assertNotNull($this->proposal->fresh());
        $this->assertSame('Uji', $this->proposal->fresh()->judul);
        $this->assertSame(2, $this->memberCount());
    }

    public function test_hapus_dengan_id_array_tidak_menghapus_proposal_orang_lain()
    {
        $milikOrang = Proposal::create(['period_id' => $this->period->id, 'skema' => 'PKM-K', 'judul' => 'Orang', 'status' => 'kompilasi']);
        $milikOrang->students()->attach($this->orang->student->id, ['jabatan' => 'Ketua']);

        $this->actingAs($this->ketua)->delete('/student/usulan/delete', ['id' => [$this->proposal->id, $milikOrang->id]])->assertNotFound();

        $this->assertNotNull($milikOrang->fresh());
        $this->assertNotNull($this->proposal->fresh());
    }

    public function test_review_memakai_periode_milik_proposal()
    {
        $this->actingAs($this->anggota)->get('/student/usulan/review/' . $this->proposal->id)
            ->assertViewHas('periode', function ($periode) {
                return $periode->id === $this->period->id;
            });
    }
}
