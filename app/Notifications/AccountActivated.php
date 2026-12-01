<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AccountActivated extends Notification
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Akun Anda telah aktif',
            'message' => 'Selamat datang di INKLUSIA. Anda kini dapat menggunakan seluruh fitur sesuai role.',
            'url' => route('dashboard'),
            'icon' => 'bi-check-circle',
        ];
    }
}
