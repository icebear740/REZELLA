<?php

namespace App\Domain\Assessment\Policies;

use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy
{
    public function view(User $user, Assessment $assessment): bool
    {
        return $assessment->user_id === $user->id;
    }

    public function update(User $user, Assessment $assessment): bool
    {
        return $assessment->user_id === $user->id;
    }

    public function confirm(User $user, Assessment $assessment): bool
    {
        return $assessment->user_id === $user->id;
    }
}
