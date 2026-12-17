<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Akun yang dibuat admin (form / import): tanpa password default. Akun dibuat pending lalu
 * pemiliknya membuat password lewat link email (berlaku 3 hari). Reset password = kirim link baru.
 */
class AccountService
{
    /**
     * @param string $role student|teacher
     * @param array $userData email, username, name, no_hp
     * @param array $profileData data tabel students/teachers
     * @return array [User $user, string|null $mailError]
     */
    public function createPending($role, array $userData, array $profileData)
    {
        $user = DB::transaction(function () use ($role, $userData, $profileData) {
            $user = User::create(array_merge($userData, User::pendingAttributes()));
            $user->assignRole($role);
            $user->{$role}()->create($profileData);

            return $user;
        });

        return [$user, $this->sendLink($user, false)];
    }

    // null bila terkirim, pesan error bila gagal (akun tetap ada; admin bisa kirim ulang).
    public function sendLink(User $user, $reset)
    {
        try {
            $user->sendActivationLink(4320, $reset);
            return null;
        } catch (\Exception $e) {
            Log::error("AccountService@sendLink {$user->username}: {$e->getMessage()}");
            return 'Email ke ' . $user->email . ' gagal dikirim.';
        }
    }

    /**
     * Reset oleh admin: password lama langsung tidak berlaku, pemilik membuat password baru lewat email.
     * Akun pending (belum aktivasi) cukup dikirimi ulang link aktivasi.
     */
    public function resetPassword(User $user)
    {
        $pending = $user->email_verified_at === null && $user->status === 'nonaktif';
        if ($pending) {
            return $this->sendLink($user, false);
        }

        $oldPassword = $user->password;
        $user->forceFill(['password' => User::pendingAttributes()['password']])->save();

        $error = $this->sendLink($user, true);
        if ($error) {
            // Email gagal: kembalikan password lama supaya pengguna tidak terkunci.
            $user->forceFill(['password' => $oldPassword])->save();
        }

        return $error;
    }
}
