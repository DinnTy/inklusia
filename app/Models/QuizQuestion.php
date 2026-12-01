<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizQuestion extends Model
{
    public const TYPES = [
        'multiple_choice' => 'Pilihan ganda',
        'true_false' => 'Benar / salah',
        'matching' => 'Mencocokkan',
        'ordering' => 'Mengurutkan (geser atau tombol)',
        'flashcard' => 'Flashcard',
    ];

    protected $fillable = ['quiz_id', 'type', 'prompt', 'hint', 'explanation', 'points', 'position'];

    protected $casts = ['points' => 'integer', 'position' => 'integer'];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuizOption::class)->orderBy('position')->orderBy('id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
