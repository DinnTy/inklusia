<?php

namespace App\Policies;

use App\Models\Consultation;
use App\Models\User;

/**
 * Percakapan bersifat privat: hanya orang tua & guru peserta dengan penugasan sah.
 * Admin TIDAK otomatis memiliki akses ke isi percakapan.
 */
class ConsultationPolicy
{
    public function view(User $user, Consultation $consultation): bool
    {
        return $consultation->isParticipant($user) && $this->assignmentStillValid($consultation);
    }

    public function create(User $user): bool
    {
        return $user->isParent();
    }

    public function reply(User $user, Consultation $consultation): bool
    {
        return $this->view($user, $consultation) && $consultation->status !== 'closed';
    }

    public function updateStatus(User $user, Consultation $consultation): bool
    {
        return $this->view($user, $consultation);
    }

    private function assignmentStillValid(Consultation $consultation): bool
    {
        return $consultation->student?->parent_id === $consultation->parent_id
            && $consultation->teacher?->teachesStudent($consultation->student_profile_id);
    }
}
