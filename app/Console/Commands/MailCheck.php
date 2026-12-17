<?php

namespace App\Console\Commands;

use App\Helpers\SesSmtp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Periksa konfigurasi email (khususnya Amazon SES) dan, bila diberi alamat, kirim email uji.
 * Tidak mencetak secret/password; key hanya ditampilkan ter-mask.
 *
 *   php artisan simpkm:mail-check
 *   php artisan simpkm:mail-check admin@contoh.ac.id
 */
class MailCheck extends Command
{
    protected $signature = 'simpkm:mail-check {to? : Alamat tujuan email uji}';

    protected $description = 'Periksa konfigurasi email (Amazon SES / SMTP) dan kirim email uji';

    private $errors = 0;

    public function handle()
    {
        $this->errors = 0; // instance command bisa dipakai ulang dalam satu proses
        $mailer = config('mail.default');
        $this->info("Mailer: {$mailer}");

        $from = config('mail.from.address');
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $this->problem('MAIL_FROM_ADDRESS kosong / tidak valid. Harus alamat atau domain yang sudah diverifikasi di SES.');
        } else {
            $this->line("Pengirim: " . config('mail.from.name') . " <{$from}>  (harus terverifikasi di SES)");
        }

        if ($mailer === 'ses') {
            $this->checkSesApi();
        } elseif ($mailer === 'smtp') {
            $this->checkSmtp();
        }

        if (strpos((string) config('app.url'), 'https://') !== 0) {
            $this->warn('APP_URL bukan https:// — logo email & link aktivasi memakai APP_URL.');
        }

        if ($this->errors) {
            $this->error("{$this->errors} masalah konfigurasi. Perbaiki .env lalu `php artisan config:clear` (atau config:cache).");
            return 1;
        }

        if ($to = $this->argument('to')) {
            try {
                Mail::raw("Email uji dari SIMPKM.\n\nKalau email ini sampai, konfigurasi pengiriman email sudah benar.", function ($m) use ($to) {
                    $m->to($to)->subject('Email uji SIMPKM');
                });
                $this->info("Email uji terkirim ke {$to}. Cek inbox/spam.");
            } catch (\Throwable $e) {
                $this->error('Gagal mengirim: ' . $e->getMessage());
                $this->line('Penyebab umum SES: akun masih sandbox (penerima harus diverifikasi), pengirim belum diverifikasi, region salah, atau kredensial IAM tanpa izin ses:SendRawEmail.');
                return 1;
            }
        }

        return 0;
    }

    // MAIL_MAILER=ses: Laravel memanggil API SES dengan secret key apa adanya (tanpa konversi).
    private function checkSesApi()
    {
        $ses = config('services.ses');
        if (empty($ses['key']) || empty($ses['secret'])) {
            $this->problem('MAIL_AWS_ACCESS_KEY_ID / MAIL_AWS_SECRET_ACCESS_KEY kosong. Tanpa keduanya AWS SDK memakai AWS_ACCESS_KEY_ID (kunci S3) dan pengiriman gagal.');
            return;
        }
        if (SesSmtp::looksLikeSmtpPassword($ses['secret'])) {
            $this->problem('MAIL_AWS_SECRET_ACCESS_KEY berisi password SMTP. Untuk MAIL_MAILER=ses isi dengan secret access key IAM asli.');
        }
        $this->line('Access key: ' . $this->mask($ses['key']) . ', region: ' . $ses['region']);
        $this->line('Catatan: MAIL_HOST/MAIL_PORT/MAIL_USERNAME/MAIL_PASSWORD tidak dipakai saat MAIL_MAILER=ses.');
    }

    // MAIL_MAILER=smtp ke endpoint SES: password harus hasil konversi, bukan secret key mentah.
    private function checkSmtp()
    {
        $smtp = config('mail.mailers.smtp');
        $this->line("SMTP: {$smtp['host']}:{$smtp['port']} ({$smtp['encryption']}), user " . $this->mask((string) $smtp['username']));

        if (!preg_match('/^email-smtp\.([a-z0-9-]+)\.amazonaws\.com$/', (string) $smtp['host'], $m)) {
            return; // SMTP biasa, bukan SES
        }

        if (!SesSmtp::looksLikeSmtpPassword($smtp['password'])) {
            $this->problem('MAIL_PASSWORD bukan password SMTP SES (harus 44 karakter diawali "B"). Kemungkinan masih secret key mentah: jalankan `php artisan simpkm:ses-smtp-password --region=' . $m[1] . '` dan isi hasilnya ke MAIL_PASSWORD.');
        } elseif (config('services.ses.secret') && !SesSmtp::looksLikeSmtpPassword(config('services.ses.secret'))
            && SesSmtp::password(config('services.ses.secret'), $m[1]) !== $smtp['password']) {
            $this->warn('MAIL_PASSWORD tidak cocok dengan hasil konversi MAIL_AWS_SECRET_ACCESS_KEY untuk region ' . $m[1] . '. Pastikan dibuat dari secret key & region yang sama.');
        }
    }

    private function problem($message)
    {
        $this->errors++;
        $this->error('✗ ' . $message);
    }

    private function mask($value)
    {
        return strlen($value) > 8 ? substr($value, 0, 4) . str_repeat('*', strlen($value) - 8) . substr($value, -4) : '****';
    }
}
