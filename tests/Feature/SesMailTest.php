<?php

namespace Tests\Feature;

use App\Helpers\SesSmtp;
use Tests\TestCase;

class SesMailTest extends TestCase
{
    // Contoh secret key dari dokumentasi AWS; nilai harapan dihitung dengan skrip Python resmi AWS
    // (https://docs.aws.amazon.com/ses/latest/dg/smtp-credentials.html).
    private $secret = 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY';

    public function test_konversi_secret_key_sama_dengan_skrip_resmi_aws()
    {
        $this->assertSame('BLBM/9hSUELfq8Gw+rU1YcBjkOxGbhT2XG763xVLGWL9', SesSmtp::password($this->secret, 'us-east-1'));
        $this->assertSame('BPFxvU6FSotUttFTKPPijavrWlByiD8MvThjbo1MuvNt', SesSmtp::password($this->secret, 'ap-southeast-1'));

        $this->assertTrue(SesSmtp::looksLikeSmtpPassword(SesSmtp::password($this->secret, 'us-east-1')));
        $this->assertFalse(SesSmtp::looksLikeSmtpPassword($this->secret));

        $this->expectException(\InvalidArgumentException::class);
        SesSmtp::password($this->secret, 'ap-southeast-3');
    }

    public function test_perintah_konversi_memakai_secret_dari_konfigurasi()
    {
        config(['services.ses.secret' => $this->secret, 'services.ses.region' => 'ap-southeast-1']);
        $this->artisan('simpkm:ses-smtp-password')->expectsOutput('BPFxvU6FSotUttFTKPPijavrWlByiD8MvThjbo1MuvNt')->assertExitCode(0);
        $this->artisan('simpkm:ses-smtp-password --region=us-east-1')->expectsOutput('BLBM/9hSUELfq8Gw+rU1YcBjkOxGbhT2XG763xVLGWL9');

        config(['services.ses.secret' => null]);
        $this->artisan('simpkm:ses-smtp-password')->assertExitCode(1);
    }

    public function test_kredensial_ses_terpisah_dari_kunci_s3()
    {
        $services = file_get_contents(config_path('services.php'));
        $this->assertStringContainsString("env('MAIL_AWS_ACCESS_KEY_ID')", $services);
        $this->assertStringContainsString("env('MAIL_AWS_SECRET_ACCESS_KEY')", $services);
        $this->assertStringContainsString("env('MAIL_AWS_DEFAULT_REGION'", $services);
    }

    public function test_mail_check_ses()
    {
        config(['mail.default' => 'ses', 'mail.from.address' => 'noreply@itsk.ac.id', 'app.url' => 'https://simpkm.itsk.ac.id']);

        config(['services.ses' => ['key' => null, 'secret' => null, 'region' => 'ap-southeast-1']]);
        $this->artisan('simpkm:mail-check')->assertExitCode(1);

        config(['services.ses' => ['key' => 'AKIAEXAMPLE12345678', 'secret' => $this->secret, 'region' => 'ap-southeast-1']]);
        $this->artisan('simpkm:mail-check')->assertExitCode(0);
    }

    public function test_mail_check_smtp_ses_menolak_secret_key_mentah()
    {
        config([
            'mail.default' => 'smtp', 'mail.from.address' => 'noreply@itsk.ac.id', 'app.url' => 'https://simpkm.itsk.ac.id',
            'mail.mailers.smtp.host' => 'email-smtp.ap-southeast-1.amazonaws.com', 'mail.mailers.smtp.port' => 587,
            'mail.mailers.smtp.encryption' => 'tls', 'mail.mailers.smtp.username' => 'AKIAEXAMPLE12345678',
            'services.ses.secret' => $this->secret,
        ]);

        config(['mail.mailers.smtp.password' => $this->secret]); // secret mentah -> gagal login SMTP
        $this->artisan('simpkm:mail-check')->assertExitCode(1);

        config(['mail.mailers.smtp.password' => SesSmtp::password($this->secret, 'ap-southeast-1')]);
        $this->artisan('simpkm:mail-check')->assertExitCode(0);
    }
}
