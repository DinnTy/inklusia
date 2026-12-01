<?php

namespace App\Policies;

use App\Models\LearningSubmission;
use App\Models\User;

class LearningSubmissionPolicy
{
    public function view(User $user, LearningSubmission $submission): bool
    {
        return $submission->activity?->teacher_id === $user->id
            || $submission->student?->user_id === $user->id
            || $submission->student?->parent_id === $user->id;
    }

    public function review(User $user, LearningSubmission $submission): bool
    {
        return $user->isTeacher() && $submission->activity?->teacher_id === $user->id;
    }
}
