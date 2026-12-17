<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LogViewerAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user($username, $role)
    {
        Role::findOrCreate($role);
        $u = User::create(['username' => $username, 'name' => $username, 'email' => "$username@mail.com",
            'password' => 'x', 'status' => 'aktif', 'email_verified_at' => now()]);
        $u->assignRole($role);
        return $u;
    }

    public function test_log_viewer_hanya_untuk_admin()
    {
        $path = '/' . config('log-viewer.route_path');

        $this->get($path)->assertForbidden();
        $this->getJson($path . '/api/files')->assertForbidden();

        $this->actingAs($this->user('1001', 'student'))->get($path)->assertForbidden();
        $this->actingAs($this->user('0701', 'teacher'))->getJson($path . '/api/files')->assertForbidden();

        $this->actingAs($this->user('admin', 'admin'))->get($path)->assertOk();
    }
}
