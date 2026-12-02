<?php

namespace App\Domain\Planning\Policies;

use App\Models\MealPlan;
use App\Models\User;

class MealPlanPolicy
{
    public function view(User $user, MealPlan $mealPlan): bool
    {
        return $mealPlan->user_id === $user->id;
    }

    public function approve(User $user, MealPlan $mealPlan): bool
    {
        return $mealPlan->user_id === $user->id;
    }

    public function adapt(User $user, MealPlan $mealPlan): bool
    {
        return $mealPlan->user_id === $user->id;
    }
}
