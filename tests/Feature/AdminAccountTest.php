<?php

namespace Tests\Feature;

use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use App\Notifications\ActivateAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccountTest extends TestCase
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
        $this->admin = $this->user('admin', 'admin', 'rahasia-admin');
        Notification::fake();
    }

    private function user($username, $role, $password = null)
    {
        $u = User::create(['username' => $username, 'name' => $username, 'email' => "$username@mail.com",
            'password' => Hash::make($password ?? $username), 'status' => 'aktif', 'email_verified_at' => now()]);
        $u->assignRole($role);
        return $u;
    }

    private function linkFor(User $user)
    {
        return URL::temporarySignedRoute('register.activate', now()->addDay(), ['id' => $user->id, 'hash' => $user->activationHash()]);
    }

    public function test_admin_buat_mahasiswa_tanpa_password_default_lalu_aktivasi()
    {
        $this->actingAs($this->admin)->postJson('/admin/student', [
            'nim' => '2310001', 'nama' => 'budi', 'major' => $this->major->id, 'tempat' => 'Malang',
            'tgl' => '2005-01-01', 'jk' => 'laki', 'email' => 'budi@mail.com', 'no_hp' => '081234567890',
            'password' => '$2y$10$hashDariSiakad',
        ])->assertOk()->assertJsonPath('meta.message', 'Data mahasiswa disimpan. Link aktivasi dikirim ke budi@mail.com.');

        $u = User::where('username', '2310001')->first();
        $this->assertSame('nonaktif', $u->status);
        $this->assertNull($u->email_verified_at);
        $this->assertFalse(Hash::check('2310001', $u->password));
        $this->assertNotSame('$2y$10$hashDariSiakad', $u->password);
        $this->assertTrue($u->hasRole('student'));
        Notification::assertSentTo($u, ActivateAccount::class, function ($n) {
            return !$n->reset && $n->minutes === 4320;
        });

        $url = $this->linkFor($u);
        auth()->logout();
        $this->post($url, ['password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])->assertRedirect(route('login'));
        $u->refresh();
        $this->assertSame('aktif', $u->status);
        $this->assertTrue(Hash::check('passwordbaru1', $u->password));
        $this->get($url)->assertRedirect(route('register')); // sekali pakai
    }

    public function test_reset_dosen_kirim_link_dan_status_tetap()
    {
        $dosen = $this->user('0701', 'teacher', 'lama-12345');
        $dosen->update(['status' => 'nonaktif']); // dinonaktifkan admin

        $this->actingAs($this->admin)->postJson('/admin/teacher/reset-password', ['id' => $dosen->id])
            ->assertOk()->assertJsonPath('meta.message', 'Link atur password dikirim ke 0701@mail.com.');

        $dosen->refresh();
        $this->assertFalse(Hash::check('lama-12345', $dosen->password));
        $this->assertFalse(Hash::check('0701', $dosen->password));
        Notification::assertSentTo($dosen, ActivateAccount::class, function ($n) {
            return $n->reset;
        });

        auth()->logout();
        $this->post($this->linkFor($dosen), ['password' => 'barubaru1', 'password_confirmation' => 'barubaru1']);
        $dosen->refresh();
        $this->assertTrue(Hash::check('barubaru1', $dosen->password));
        $this->assertSame('nonaktif', $dosen->status); // reset tidak mengaktifkan akun yang dinonaktifkan admin
    }

    public function test_akun_pending_yang_dinonaktifkan_admin_tidak_aktif_lewat_link()
    {
        $this->actingAs($this->admin)->postJson('/admin/teacher', [
            'nidn' => '0799', 'name' => 'Dosen Baru', 'major' => $this->major->id, 'email' => 'baru@mail.com', 'no_hp' => '081234567890',
        ])->assertOk();
        $dosen = User::where('username', '0799')->first();
        $url = $this->linkFor($dosen);

        // admin menonaktifkan (toggle dua kali: pending nonaktif -> aktif -> nonaktif)
        $this->actingAs($this->admin)->postJson('/admin/teacher/toggle', ['id' => $dosen->id])->assertOk();
        $this->actingAs($this->admin)->postJson('/admin/teacher/toggle', ['id' => $dosen->id])->assertOk();
        $this->assertSame('nonaktif', $dosen->fresh()->status);

        auth()->logout();
        $this->post($url, ['password' => 'barubaru1', 'password_confirmation' => 'barubaru1']);
        $this->assertSame('nonaktif', $dosen->fresh()->status);
    }

    public function test_email_aktivasi_dan_reset_berbahasa_indonesia()
    {
        foreach ([false, true] as $reset) {
            $html = (string) (new ActivateAccount(4320, $reset))->toMail($this->admin)->render();
            foreach (['Regards', 'having trouble', 'All rights reserved', 'Hello!'] as $en) {
                $this->assertStringNotContainsString($en, $html);
            }
            $this->assertStringContainsString('Salam', $html);
            $this->assertStringContainsString('ke browser Anda', $html);
        }
    }

    public function test_reset_gagal_kirim_email_password_lama_tetap()
    {
        $dosen = $this->user('0702', 'teacher', 'lama-12345');
        Notification::shouldReceive('send')->andThrow(new \Exception('SMTP mati'));

        $this->actingAs($this->admin)->postJson('/admin/teacher/reset-password', ['id' => $dosen->id])->assertStatus(500);
        $this->assertTrue(Hash::check('lama-12345', $dosen->fresh()->password));
    }

    public function test_endpoint_mahasiswa_dosen_tidak_bisa_menyentuh_admin()
    {
        foreach (['/admin/student/toggle', '/admin/student/reset-password', '/admin/teacher/toggle', '/admin/teacher/reset-password'] as $url) {
            $this->actingAs($this->admin)->postJson($url, ['id' => $this->admin->id])->assertStatus(404);
        }
        $this->assertSame('aktif', $this->admin->fresh()->status);
        $this->assertTrue(Hash::check('rahasia-admin', $this->admin->fresh()->password));
    }

    public function test_admin_aktif_terakhir_tidak_bisa_dinonaktifkan()
    {
        $this->actingAs($this->admin)->putJson('/admin/user/update/admin', ['id' => $this->admin->id, 'status' => 'nonaktif'])
            ->assertStatus(422);
        $this->assertSame('aktif', $this->admin->fresh()->status);
    }

    public function test_role_bawaan_tidak_bisa_diganti_nama()
    {
        $role = Role::where('name', 'admin')->first();
        $this->actingAs($this->admin)->putJson('/admin/ref-role/update', ['id' => $role->id, 'name' => 'superadmin'])->assertStatus(422);
        $this->assertSame('admin', $role->fresh()->name);
    }

    public function test_import_membuat_akun_pending_dan_melewati_duplikat()
    {
        $this->user('2310009', 'student');
        $sheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet->getActiveSheet()->fromArray([
            ['nama', 'email', 'nim', 'id_prodi'],
            ['Ani', 'ani@mail.com', '2310010', $this->major->id],
            ['Dobel', 'dobel@mail.com', '2310009', $this->major->id],
            ['Tanpa Email', '', '2310011', $this->major->id],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sheet))->save($path);
        $excelBefore = Storage::files('excel');

        $res = $this->actingAs($this->admin)->postJson('/admin/user/import', [
            'role' => 'student', 'file' => new UploadedFile($path, 'mhs.xlsx', null, null, true),
        ])->assertOk()->json();
        @unlink($path);

        $this->assertStringContainsString('1 user berhasil diimport', $res['msg']);
        $this->assertStringContainsString('Baris 3: NIM 2310009', $res['msg']);
        $ani = User::where('username', '2310010')->first();
        $this->assertSame('nonaktif', $ani->status);
        $this->assertFalse(Hash::check('2310010', $ani->password));
        $this->assertSame('2310010', $ani->student->nim);
        Notification::assertSentTo($ani, ActivateAccount::class);
        $this->assertSame($excelBefore, Storage::files('excel')); // file excel tidak disimpan
    }

    public function test_password_sim_terenkripsi_dan_tidak_bocor_di_json()
    {
        $mhs = $this->user('2310020', 'student');
        $mhs->student()->create(['nim' => '2310020', 'nama' => 'Mhs', 'major_id' => $this->major->id]);

        $this->actingAs($this->admin)->putJson('/admin/user/sim', ['id' => $mhs->id, 'username_sim' => 'u1', 'password_sim' => 'RahasiaSIM'])->assertStatus(201);

        $raw = DB::table('students')->where('nim', '2310020')->value('password_sim');
        $this->assertNotSame('RahasiaSIM', $raw);
        $this->actingAs($this->admin)->getJson('/admin/user/sim/' . $mhs->id)->assertJsonPath('data.password_sim', 'RahasiaSIM');
        $this->assertArrayNotHasKey('password_sim', Student::where('nim', '2310020')->first()->toArray());
    }

    public function test_password_default_wajib_diganti()
    {
        \App\Models\Period::create(['tahun' => 2026, 'status' => 'aktif', 'pendaftaran' => 'buka']);
        $mhs = $this->user('2310030', 'student'); // password = username
        $mhs->student()->create(['nim' => '2310030', 'nama' => 'Mhs', 'major_id' => $this->major->id]);
        $this->post('/login', ['username' => '2310030', 'password' => '2310030'])->assertRedirect('/home');
        $this->assertTrue(session('must_change_password'));

        $this->get('/student/usulan')->assertRedirect(route('home'));
        $this->getJson('/student/profile')->assertStatus(403);

        $this->postJson('/change-password', ['old_password' => '2310030', 'password' => '2310030', 'password_confirmation' => '2310030'])->assertStatus(422);
        $this->postJson('/change-password', ['old_password' => '2310030', 'password' => 'barubaru1', 'password_confirmation' => 'barubaru1'])->assertOk();

        $this->assertNull(session('must_change_password'));
        $this->get('/student/usulan')->assertOk();
    }
}
