<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    // Kredensial SES terpisah dari AWS_* (dipakai disk S3 cloudhost). Jangan diganti ke AWS_*:
    // bila kosong, AWS SDK diam-diam memakai AWS_ACCESS_KEY_ID milik S3 dan email gagal.
    'ses' => [
        'key' => env('MAIL_AWS_ACCESS_KEY_ID'),
        'secret' => env('MAIL_AWS_SECRET_ACCESS_KEY'),
        'region' => env('MAIL_AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    
    'siakad' => [
        'url' => env('SIAKAD_URL'),
        'token' => env('SIAKAD_TOKEN'),
    ],
    
    'neosiakad' => [
        'url' => env('NEOSIAKAD_URL'),
        'token' => env('NEOSIAKAD_TOKEN'),
    ],

];
