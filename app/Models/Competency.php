<?php

namespace App\Models;

use App\Support\EducationLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kompetensi / kemampuan yang sedang dikembangkan siswa. */
class Competency extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'subject', 'education_level', 'description', 'created_by'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(LearningMaterial::class, 'material_competencies')->withTimestamps();
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function masteries(): HasMany
    {
        return $this->hasMany(CompetencyMastery::class);
    }

    public function levelLabel(): string
    {
        return EducationLevel::label($this->education_level);
    }

    public function label(): string
    {
        return $this->code ? "{$this->code} — {$this->name}" : $this->name;
    }
}
