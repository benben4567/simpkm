<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

// Tidak di-queue: pemanggil perlu tahu kalau pengiriman gagal.
// Dipakai untuk aktivasi (registrasi / akun dari admin) dan atur ulang password oleh admin.
class ActivateAccount extends Notification
{
    public $minutes;
    public $reset;

    public function __construct($minutes = 60, $reset = false)
    {
        $this->minutes = $minutes;
        $this->reset = $reset;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $url = URL::temporarySignedRoute('register.activate', now()->addMinutes($this->minutes), [
            'id' => $notifiable->getKey(),
            'hash' => $notifiable->activationHash(),
        ]);

        $berlaku = $this->minutes >= 1440 ? intdiv($this->minutes, 1440) . ' hari' : $this->minutes . ' menit';

        return (new MailMessage)
            ->subject($this->reset ? 'Atur Ulang Password SIMPKM' : 'Aktivasi Akun SIMPKM')
            ->greeting('Hai, ' . $notifiable->name . '!')
            ->line($this->reset
                ? 'Admin SIMPKM mengatur ulang password akun Anda. Klik tombol di bawah untuk membuat password baru.'
                : 'Klik tombol di bawah untuk mengaktifkan akun SIMPKM Anda dan membuat password.')
            ->action($this->reset ? 'Buat Password Baru' : 'Aktivasi Akun', $url)
            ->line('Link berlaku ' . $berlaku . ' dan hanya bisa dipakai sekali. Username Anda: ' . $notifiable->username . '.')
            ->line('Jika Anda tidak merasa meminta ini, abaikan email ini.');
    }
}
