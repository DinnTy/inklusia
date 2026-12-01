<?php

namespace App\Notifications;

use App\Models\LearningSubmission;
use Illuminate\Notifications\Notification;

class SubmissionReviewed extends Notification
{
    public function __construct(public LearningSubmission $submission) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $activity = $this->submission->activity;

        return [
            'title' => 'Tugas sudah ditinjau',
            'message' => $activity->title.' — '.$this->submission->statusLabel(),
            'url' => $notifiable->isStudent()
                ? route('student.activities.show', $activity)
                : route('parent.children.progress', $this->submission->student_profile_id),
            'icon' => 'bi-patch-check',
        ];
    }
}
