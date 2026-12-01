<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ConsultationMessage */
class ConsultationMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'sender' => $this->whenLoaded('sender', fn () => ['id' => $this->sender->id, 'name' => $this->sender->name]),
            'is_mine' => $request->user()?->id === $this->sender_id,
            'read_at' => $this->read_at?->toIso8601String(),
            'sent_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
