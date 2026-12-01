<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Consultation */
class ConsultationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'preferred_at' => $this->preferred_at?->toIso8601String(),
            'schedule' => [
                'scheduled_at' => $this->scheduled_at?->toIso8601String(),
                'meeting_mode' => $this->meeting_mode,
                'meeting_mode_label' => $this->meetingModeLabel(),
                'meeting_location' => $this->meeting_location,
            ],
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'parent' => $this->whenLoaded('parent', fn () => $this->parent->only(['id', 'name'])),
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher->only(['id', 'name'])),
            'student' => $this->whenLoaded('student', fn () => $this->student->only(['id', 'full_name'])),
            'unread_count' => $this->when(isset($this->unread_count), fn () => (int) $this->unread_count),
            'messages' => ConsultationMessageResource::collection($this->whenLoaded('messages')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
