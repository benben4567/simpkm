<?php

namespace App\Helpers;

/**
 * Amazon SES SMTP: password SMTP BUKAN secret access key mentah. Password diturunkan dari secret key
 * dengan rumus resmi AWS: https://docs.aws.amazon.com/ses/latest/dg/smtp-credentials.html
 * Hanya dibutuhkan bila MAIL_MAILER=smtp. Dengan MAIL_MAILER=ses (API), Laravel memakai secret key langsung.
 */
class SesSmtp
{
    // Region yang punya endpoint SMTP SES (daftar resmi AWS).
    const REGIONS = [
        'us-east-2', 'us-east-1', 'us-west-1', 'us-west-2', 'ap-south-1', 'ap-northeast-3', 'ap-northeast-2',
        'ap-southeast-1', 'ap-southeast-2', 'ap-northeast-1', 'ca-central-1', 'eu-central-1', 'eu-west-1',
        'eu-west-2', 'eu-west-3', 'eu-north-1', 'sa-east-1', 'us-gov-west-1', 'us-gov-east-1',
    ];

    public static function password($secretAccessKey, $region)
    {
        if (!in_array($region, self::REGIONS, true)) {
            throw new \InvalidArgumentException("Region {$region} tidak punya endpoint SMTP SES.");
        }

        // Konstanta dari AWS, jangan diubah.
        $signature = hash_hmac('sha256', '11111111', 'AWS4' . $secretAccessKey, true);
        foreach ([$region, 'ses', 'aws4_request', 'SendRawEmail'] as $message) {
            $signature = hash_hmac('sha256', $message, $signature, true);
        }

        return base64_encode(chr(0x04) . $signature);
    }

    // Password SMTP SES selalu 44 karakter base64 diawali "B" (byte versi 0x04). Secret key mentah 40 karakter.
    public static function looksLikeSmtpPassword($value)
    {
        return is_string($value) && strlen($value) === 44 && $value[0] === 'B' && base64_decode($value, true) !== false;
    }
}
