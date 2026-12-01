<?php

namespace App\Notifications;

use App\Models\Consultation;
use Illuminate\Notifications\Notification;

class ConsultationRequested extends Notification
{
    public function __construct(public Consultation $consultation) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Pengajuan konsultasi baru',
            'message' => $this->consultation->parent->name.' mengajukan konsultasi: '.$this->consultation->subject,
            'url' => route('teacher.consultations.show', $this->consultation),
            'icon' => 'bi-chat-dots',
        ];
    }
}
