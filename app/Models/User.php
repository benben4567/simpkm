<?php

namespace App\Models;

use App\Traits\Uuids;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\VerifyEmail;
use App\Notifications\VerifyEmailQueued;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable, Uuids, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'username', 'name', 'email', 'password', 'no_hp', 'email_verified_at', 'status'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * Send the email verification notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailQueued);
    }

    public function student()
    {
      return $this->hasOne(Student::class);
    }

    public function teacher()
    {
      return $this->hasOne(Teacher::class);
    }

    public function setNameAttribute($value)
    {
        $this->attributes['name'] = ucwords($value);
    }

    /**
     * Pengikat link aktivasi / atur password: berubah saat email atau password berubah,
     * jadi link otomatis tidak berlaku lagi setelah dipakai (password baru) atau email diganti.
     */
    public function activationHash()
    {
        return hash_hmac('sha256', $this->email . '|' . $this->password, config('app.key'));
    }

    // Akun baru dari admin/import: belum bisa login sampai pemiliknya membuat password lewat email.
    public static function pendingAttributes()
    {
        return [
            'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(40)),
            'status' => 'nonaktif',
            'email_verified_at' => null,
        ];
    }

    // Kirim link aktivasi (akun baru) / atur ulang password (reset admin). Melempar exception bila email gagal terkirim.
    // Default berlaku 3 hari (akun dari admin); registrasi mandiri memakai 60 menit.
    public function sendActivationLink($minutes = 4320, $reset = false)
    {
        $this->notify(new \App\Notifications\ActivateAccount($minutes, $reset));
    }
}
