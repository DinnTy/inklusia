<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\LearningProgress */
class ProgressNoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'title' => $this->title,
            'note' => $this->note,
            'achievement_level' => $this->achievement_level,
            'achievement_label' => $this->levelLabel(),
            'observed_on' => $this->observed_on?->toDateString(),
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher?->only(['id', 'name'])),
        ];
    }
}
