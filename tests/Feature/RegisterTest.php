<?php

namespace Tests\Feature;

use App\Models\Major;
use App\Models\User;
use App\Notifications\ActivateAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private $siakad = [
        'nim' => '2310001', 'nama_mahasiswa' => 'budi santoso', 'kode_prodi' => '14401',
        'telepon' => '081234567889', 'email' => 'budi.santoso@mail.com', 'password' => '',
        'jenis_kelamin' => 'L', 'tempat_lahir' => 'Malang', 'tanggal_lahir' => '2005-01-01',
    ];

    private $siakadNow;
    private $faked = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        Role::create(['name' => 'student']);
        Major::forceCreate(['kode_prodi' => '14401', 'jenjang' => 'S1', 'nama' => 'Keperawatan']);
        Notification::fake();
    }

    private function fakeSiakad(array $override = [])
    {
        // Http::fake menumpuk (fake pertama menang), jadi fake sekali dan baca data terbaru lewat closure
        $this->siakadNow = array_merge($this->siakad, $override);
        if (!$this->faked) {
            $this->faked = true;
            Http::fake(function () { return Http::response(['data' => $this->siakadNow]); });
        }
    }

    private function form()
    {
        return ['angkatan' => '2023', 'nim' => '2310001'];
    }

    public function test_check_nim_masks_contact_data()
    {
        $this->fakeSiakad();
        $this->postJson('/register/check-nim', $this->form())
            ->assertOk()
            ->assertJsonPath('data.email', 'budi.sant***@mail.com')
            ->assertJsonPath('data.telepon', '0812******89');
    }

    public function test_empty_siakad_email_is_rejected()
    {
        $this->fakeSiakad(['email' => '']);
        $this->postJson('/register/check-nim', $this->form())->assertStatus(422);
        $this->post('/register', $this->form())->assertSessionHas('error');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_full_flow_pending_then_activate()
    {
        $this->fakeSiakad();
        $this->post('/register', $this->form())->assertRedirect(route('login'));
        $this->assertGuest();

        $user = User::where('username', '2310001')->first();
        $this->assertSame('nonaktif', $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->student);
        Notification::assertSentTo($user, ActivateAccount::class);

        // belum aktif -> tidak bisa login walau tahu NIM
        $this->post('/login', ['username' => '2310001', 'password' => '2310001'])->assertSessionHasErrors();

        // daftar ulang dengan email Siakad baru -> akun sama, email ter-update, link lama tidak berlaku
        $oldUrl = $this->activationUrl($user);
        $this->fakeSiakad(['email' => 'budi.baru@mail.com']);
        $this->post('/register', $this->form())->assertRedirect(route('login'));
        $this->assertDatabaseCount('users', 1);
        $user->refresh();
        $this->assertSame('budi.baru@mail.com', $user->email);
        $this->get($oldUrl)->assertRedirect(route('register'));

        // aktivasi dengan link valid
        $url = $this->activationUrl($user);
        $this->get($url)->assertOk()->assertSee('Buat Password');
        $this->post($url, ['password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect(route('login'));

        $user->refresh();
        $this->assertSame('aktif', $user->status);
        $this->assertNotNull($user->email_verified_at);

        // link sekali pakai, cek NIM sekarang ditolak
        $this->get($url)->assertRedirect(route('register'));
        $this->postJson('/register/check-nim', $this->form())->assertStatus(409);

        $this->post('/login', ['username' => '2310001', 'password' => 'rahasia123']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_tampered_or_expired_link_rejected()
    {
        $this->fakeSiakad();
        $this->post('/register', $this->form());
        $user = User::first();

        $this->get($this->activationUrl($user) . 'x')->assertRedirect(route('register'));
        $expired = URL::temporarySignedRoute('register.activate', now()->subMinute(), ['id' => $user->id, 'hash' => $user->activationHash()]);
        $this->get($expired)->assertRedirect(route('register'));
    }

    public function test_admin_disabled_account_cannot_reregister()
    {
        $this->fakeSiakad();
        User::create(['username' => '2310001', 'name' => 'x', 'email' => 'lain@mail.com', 'password' => 'x',
            'status' => 'nonaktif', 'email_verified_at' => now()]);
        $this->postJson('/register/check-nim', $this->form())->assertStatus(409);
    }

    public function test_throttle_message_in_indonesian()
    {
        $this->fakeSiakad(['email' => '']);
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/register/check-nim', $this->form());
        }
        $this->postJson('/register/check-nim', $this->form())
            ->assertStatus(429)
            ->assertJson(['message' => 'Terlalu banyak percobaan. Silahkan coba lagi dalam 60 detik.']);
        $this->from('/register')->post('/register', $this->form())
            ->assertRedirect('/register')
            ->assertSessionHas('error');
    }

    private function activationUrl(User $user)
    {
        return URL::temporarySignedRoute('register.activate', now()->addMinutes(60), ['id' => $user->id, 'hash' => $user->activationHash()]);
    }
}
