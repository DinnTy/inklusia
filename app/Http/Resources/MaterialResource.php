<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\LearningMaterial */
class MaterialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'subject' => $this->subject,
            'education_level' => $this->education_level,
            'education_level_label' => $this->levelLabel(),
            'category' => $this->whenLoaded('category', fn () => $this->category?->only(['id', 'name'])),
            'description' => $this->description,
            'content' => $this->when($request->routeIs('api.materials.show'), $this->content),
            'visibility' => $this->visibility,
            'is_published' => $this->is_published,
            'published_at' => $this->published_at?->toIso8601String(),
            'author' => $this->whenLoaded('author', fn () => $this->author?->only(['id', 'name'])),
            'learning_needs' => $this->whenLoaded('learningNeeds', fn () => $this->learningNeeds->map(fn ($n) => ['id' => $n->id, 'name' => $n->name])),
            'formats' => MaterialFormatResource::collection($this->whenLoaded('formats')),
            'assigned_students' => $this->when(
                $request->user()?->id === $this->author_id && $this->relationLoaded('students'),
                fn () => $this->students->map(fn ($s) => ['id' => $s->id, 'full_name' => $s->full_name])
            ),
            'url' => route('learning.show', $this->slug),
        ];
    }
}
