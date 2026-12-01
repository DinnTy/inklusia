<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizOption extends Model
{
    protected $fillable = ['quiz_question_id', 'label', 'match_text', 'is_correct', 'position'];

    // Kunci jawaban tidak pernah ikut terserialisasi ke JSON/halaman siswa.
    protected $hidden = ['is_correct', 'match_text'];

    protected $casts = ['is_correct' => 'boolean', 'position' => 'integer'];

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuizQuestion::class, 'quiz_question_id');
    }
}
