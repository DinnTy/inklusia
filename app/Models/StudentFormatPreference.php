<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentFormatPreference extends Model
{
    protected $fillable = ['student_profile_id', 'learning_format_id', 'rank'];

    protected $casts = ['rank' => 'integer'];

    public function format(): BelongsTo
    {
        return $this->belongsTo(LearningFormat::class, 'learning_format_id');
    }
}
