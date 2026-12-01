<?php

namespace App\Services;

use App\Models\Consultation;
use App\Models\ConsultationMessage;
use App\Models\User;
use App\Notifications\ConsultationRequested;
use App\Notifications\NewConsultationMessage;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class ConsultationService
{
    public function open(User $parent, array $data): Consultation
    {
        $consultation = DB::transaction(function () use ($parent, $data) {
            $consultation = Consultation::create([
                'parent_id' => $parent->id,
                'teacher_id' => $data['teacher_id'],
                'student_profile_id' => $data['student_profile_id'],
                'subject' => $data['subject'],
                'preferred_at' => $data['preferred_at'] ?? null,
                'status' => 'pending',
                'last_message_at' => now(),
            ]);

            $consultation->messages()->create(['sender_id' => $parent->id, 'body' => $data['message']]);

            return $consultation;
        });

        $consultation->load('parent', 'teacher');
        $consultation->teacher->notify(new ConsultationRequested($consultation));
        ActivityLogger::log('consultation.created', 'Konsultasi baru diajukan', $consultation);

        return $consultation;
    }

    public function reply(Consultation $consultation, User $sender, string $body): ConsultationMessage
    {
        $message = DB::transaction(function () use ($consultation, $sender, $body) {
            $message = $consultation->messages()->create(['sender_id' => $sender->id, 'body' => $body]);

            $updates = ['last_message_at' => now()];
            // Balasan pertama dari guru mengubah status menjadi "berlangsung".
            if ($consultation->status === 'pending' && $sender->id === $consultation->teacher_id) {
                $updates['status'] = 'active';
            }
            $consultation->update($updates);

            return $message;
        });

        $message->load('sender', 'consultation');
        $consultation->otherParticipant($sender)?->notify(new NewConsultationMessage($message));

        return $message;
    }

    public function markRead(Consultation $consultation, User $reader): void
    {
        $consultation->messages()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $reader->id)
            ->update(['read_at' => now()]);
    }
}
