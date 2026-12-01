<?php

return [

    /*
    | INKLUSIA tidak bergantung pada layanan pihak ketiga berbayar.
    | Layanan AI opsional untuk Tanya Inko diatur di config/inklusia.php (kunci "ai").
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

];
