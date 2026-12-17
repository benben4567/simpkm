<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function student()
    {
        Role::findOrCreate('student');
        $u = User::create(['username' => '2310030', 'name' => 'Mhs', 'email' => 'mhs@mail.com',
            'password' => Hash::make('lamalama1'), 'status' => 'aktif', 'email_verified_at' => now()]);
        $u->assignRole('student');
        return $u;
    }

    public function test_password_diganti_di_perangkat_lain_sesi_ini_keluar()
    {
        $user = $this->student();
        $this->actingAs($user)->get('/student/panduan')->assertOk();

        $user->forceFill(['password' => Hash::make('barubaru1')])->save();

        $this->get('/student/panduan')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_ganti_password_sendiri_sesi_tetap_aktif()
    {
        $this->actingAs($this->student())->get('/student/panduan')->assertOk();

        $this->postJson('/change-password', ['old_password' => 'lamalama1', 'password' => 'barubaru1',
            'password_confirmation' => 'barubaru1'])->assertOk();

        $this->get('/student/panduan')->assertOk();
    }

    public function test_tidak_ada_header_cors()
    {
        $this->call('OPTIONS', '/api/user', [], [], [], [
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
