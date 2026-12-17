<?php

namespace App\Console\Commands;

use App\Helpers\SesSmtp;
use Illuminate\Console\Command;

/**
 * Konversi secret access key (MAIL_AWS_SECRET_ACCESS_KEY) menjadi password SMTP Amazon SES
 * dengan rumus resmi AWS. Hasilnya untuk MAIL_PASSWORD bila MAIL_MAILER=smtp.
 * Secret dibaca dari konfigurasi (tidak perlu diketik di terminal / tersimpan di history shell).
 *
 *   php artisan simpkm:ses-smtp-password
 *   php artisan simpkm:ses-smtp-password --region=ap-southeast-1
 */
class SesSmtpPassword extends Command
{
    protected $signature = 'simpkm:ses-smtp-password {--region= : Region SES (default MAIL_AWS_DEFAULT_REGION)}';

    protected $description = 'Hitung password SMTP Amazon SES dari MAIL_AWS_SECRET_ACCESS_KEY';

    public function handle()
    {
        $secret = config('services.ses.secret');
        $region = $this->option('region') ?: config('services.ses.region');

        if (!$secret) {
            $this->error('MAIL_AWS_SECRET_ACCESS_KEY kosong di .env (jalankan `php artisan config:clear` bila config di-cache).');
            return 1;
        }
        if (SesSmtp::looksLikeSmtpPassword($secret)) {
            $this->error('MAIL_AWS_SECRET_ACCESS_KEY sepertinya sudah berupa password SMTP, bukan secret access key.');
            return 1;
        }

        try {
            // Hanya password yang dicetak (seperti skrip resmi AWS), supaya mudah disalin.
            $this->line(SesSmtp::password($secret, $region));
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return 1;
        }

        return 0;
    }
}
