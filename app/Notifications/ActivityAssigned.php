<?php

namespace App\Notifications;

use App\Models\LearningActivity;
use Illuminate\Notifications\Notification;

class ActivityAssigned extends Notification
{
    public function __construct(public LearningActivity $activity) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Aktivitas baru: '.$this->activity->title,
            'message' => 'Dari '.$this->activity->teacher->name.($this->activity->due_at ? ' • batas '.$this->activity->due_at->translatedFormat('d M Y H:i') : ''),
            'url' => $notifiable->isStudent() ? route('student.activities.show', $this->activity) : route('parent.dashboard'),
            'icon' => 'bi-clipboard-check',
        ];
    }
}
