<?php

return [
    /*
    | Jika true, pengguna yang mendaftar wajib memverifikasi email sebelum
    | dapat mengakses dashboard. Aktifkan setelah konfigurasi MAIL_* siap.
    */
    'require_email_verification' => (bool) env('INKLUSIA_REQUIRE_EMAIL_VERIFICATION', false),

    /*
    | Akun guru yang mendaftar sendiri berstatus "pending" sampai diaktifkan admin.
    */
    'teacher_requires_approval' => (bool) env('INKLUSIA_TEACHER_REQUIRES_APPROVAL', true),

    /*
    | Batas ukuran unggahan (kilobyte). Sesuaikan juga upload_max_filesize & post_max_size di php.ini.
    */
    'upload_limits' => [
        'pdf' => 20480,
        'image' => 5120,
        'audio' => 30720,
        'video' => 102400,
        'caption' => 512,
        'submission' => 10240,
    ],

    // Tampilkan daftar akun demo di halaman login (hanya APP_ENV=local).
    'show_demo_accounts' => (bool) env('SEED_DEMO_DATA', false),

    /*
    | AI Learning Assistant ("Tanya Inko").
    | local  : berjalan tanpa layanan eksternal; jawaban disusun dari isi materi guru.
    | openai : layanan kompatibel "chat completions" (OpenAI, OpenRouter, Ollama, dll.).
    |          Bila gagal/tidak tersedia, otomatis kembali ke driver lokal.
    */
    'ai' => [
        'driver' => env('AI_DRIVER', 'local'),
        'base_url' => env('AI_BASE_URL'),
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL'),
        'timeout' => (int) env('AI_TIMEOUT', 20),
        'messages_per_minute' => (int) env('AI_MESSAGES_PER_MINUTE', 15),
    ],
];
