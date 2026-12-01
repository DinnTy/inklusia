<?php

namespace App\Notifications;

use App\Models\Consultation;
use Illuminate\Notifications\Notification;

class ConsultationScheduled extends Notification
{
    public function __construct(public Consultation $consultation, public bool $proposedByParent = false) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $c = $this->consultation;

        if ($this->proposedByParent) {
            return [
                'title' => 'Usulan jadwal konsultasi',
                'message' => $c->parent->name.' mengusulkan '.$c->preferred_at?->translatedFormat('l, d F Y H:i').' untuk "'.$c->subject.'"',
                'url' => route('teacher.consultations.show', $c),
                'icon' => 'bi-calendar-event',
            ];
        }

        return [
            'title' => 'Jadwal konsultasi ditetapkan',
            'message' => $c->scheduled_at?->translatedFormat('l, d F Y H:i').' • '.$c->meetingModeLabel(),
            'url' => route('parent.consultations.show', $c),
            'icon' => 'bi-calendar-check',
        ];
    }
}
