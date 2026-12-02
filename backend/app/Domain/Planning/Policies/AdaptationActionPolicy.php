<?php

namespace App\Domain\Planning\Policies;

use App\Models\AdaptationAction;
use App\Models\User;

class AdaptationActionPolicy
{
    public function approve(User $user, AdaptationAction $adaptation): bool
    {
        return $adaptation->user_id === $user->id;
    }
}
