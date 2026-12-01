<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\MaterialFormat */
class MaterialFormatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'format' => $this->format?->code,
            'format_name' => $this->format?->name,
            'file_url' => $this->hasFile() ? route('learning.file', [$this->learning_material_id, $this->id]) : null,
            'caption_url' => $this->caption_path ? route('learning.file', [$this->learning_material_id, $this->id, 'caption' => 1]) : null,
            'external_url' => $this->external_url,
            'mime_type' => $this->mime_type,
            'file_size' => $this->file_size,
            'alt_text' => $this->alt_text,
            'transcript' => $this->transcript,
        ];
    }
}
