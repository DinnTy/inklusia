<?php

namespace App\Notifications;

use App\Models\ConsultationMessage;
use Illuminate\Notifications\Notification;

class NewConsultationMessage extends Notification
{
    public function __construct(public ConsultationMessage $message) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $consultation = $this->message->consultation;
        $route = $notifiable->id === $consultation->teacher_id ? 'teacher.consultations.show' : 'parent.consultations.show';

        return [
            'title' => 'Pesan baru dari '.$this->message->sender->name,
            'message' => mb_strimwidth($this->message->body, 0, 120, '…'),
            'url' => route($route, $consultation),
            'icon' => 'bi-envelope',
        ];
    }
}
