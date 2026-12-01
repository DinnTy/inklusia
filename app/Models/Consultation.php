<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Consultation extends Model
{
    use HasFactory;

    public const MEETING_MODES = [
        'online' => 'Pertemuan daring (video call)',
        'offline' => 'Tatap muka di sekolah',
        'chat' => 'Melalui pesan INKLUSIA',
    ];

    public const STATUSES = [
        'pending' => 'Menunggu tanggapan',
        'active' => 'Berlangsung',
        'closed' => 'Selesai',
    ];

    protected $fillable = [
        'parent_id', 'teacher_id', 'student_profile_id', 'subject', 'status', 'preferred_at', 'scheduled_at',
        'meeting_mode', 'meeting_location', 'last_message_at',
    ];

    protected $casts = [
        'preferred_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'last_message_at' => 'datetime',
        'parent_id' => 'integer',
        'teacher_id' => 'integer',
        'student_profile_id' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConsultationMessage::class)->oldest();
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ConsultationMessage::class)->latestOfMany();
    }

    public function isParticipant(User $user): bool
    {
        return in_array($user->id, [$this->parent_id, $this->teacher_id], true);
    }

    public function otherParticipant(User $user): ?User
    {
        return $user->id === $this->parent_id ? $this->teacher : $this->parent;
    }

    public function unreadCountFor(User $user): int
    {
        return $this->messages()->whereNull('read_at')->where('sender_id', '!=', $user->id)->count();
    }

    public function meetingModeLabel(): ?string
    {
        return $this->meeting_mode ? (self::MEETING_MODES[$this->meeting_mode] ?? $this->meeting_mode) : null;
    }

    public function isUpcoming(): bool
    {
        return $this->scheduled_at !== null && $this->scheduled_at->isFuture() && $this->status !== 'closed';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
