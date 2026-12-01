<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialAccessLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['learning_material_id', 'student_profile_id', 'learning_format_id', 'accessed_at'];

    protected $casts = [
        'accessed_at' => 'datetime',
        'learning_material_id' => 'integer',
        'student_profile_id' => 'integer',
        'learning_format_id' => 'integer',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function format(): BelongsTo
    {
        return $this->belongsTo(LearningFormat::class, 'learning_format_id');
    }
}
