<?php

namespace App\Domain\Logging\Policies;

use App\Models\FoodLog;
use App\Models\User;

class FoodLogPolicy
{
    public function view(User $user, FoodLog $foodLog): bool
    {
        return $foodLog->user_id === $user->id;
    }

    public function update(User $user, FoodLog $foodLog): bool
    {
        return $foodLog->user_id === $user->id;
    }

    public function delete(User $user, FoodLog $foodLog): bool
    {
        return $foodLog->user_id === $user->id;
    }
}
