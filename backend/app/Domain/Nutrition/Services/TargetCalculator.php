<?php

namespace App\Domain\Nutrition\Services;

class TargetCalculator
{
    /**
     * Deterministic general-wellness daily nutrition target estimate.
     * Uses conservative bounds (never extreme low-calorie prescriptions).
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{daily_kcal: int, protein_g: int, carbs_g: int, fat_g: int, fiber_g: int, methodology: string}
     */
    public function calculateFromSnapshot(array $snapshot): array
    {
        $weightKg = max(35.0, (float) ($snapshot['current_weight_kg'] ?? 65.0));
        $heightCm = max(130.0, (float) ($snapshot['height_cm'] ?? 168.0));
        $activity = (string) ($snapshot['activity_level'] ?? 'light');
        $goal = (string) ($snapshot['goal_type'] ?? 'maintain');

        // Neutral Mifflin-St Jeor baseline (age-neutral 24y reference when birth_date omitted)
        $bmr = (10.0 * $weightKg) + (6.25 * $heightCm) - (5.0 * 24.0) - 78.0;

        $activityMultiplier = match ($activity) {
            'sedentary' => 1.2,
            'moderate' => 1.55,
            'active' => 1.725,
            default => 1.375,
        };

        $tdee = $bmr * $activityMultiplier;

        $goalAdjustment = match ($goal) {
            'fat_loss' => -300.0,
            'muscle_gain' => 250.0,
            default => 0.0,
        };

        // Conservative safety floor (1350 kcal minimum general wellness floor)
        $dailyKcal = (int) round(max(1350.0, min(3600.0, $tdee + $goalAdjustment)));

        $proteinPerKg = match ($goal) {
            'muscle_gain' => 1.6,
            'fat_loss' => 1.4,
            default => 1.2,
        };

        $proteinG = (int) round(min($weightKg * $proteinPerKg, ($dailyKcal * 0.35) / 4.0));
        $fatG = (int) round(($dailyKcal * 0.27) / 9.0);
        $carbsG = (int) round(max(80.0, ($dailyKcal - ($proteinG * 4) - ($fatG * 9)) / 4.0));
        $fiberG = (int) round(max(22.0, ($dailyKcal / 1000.0) * 14.0));

        return [
            'daily_kcal' => $dailyKcal,
            'protein_g' => $proteinG,
            'carbs_g' => $carbsG,
            'fat_g' => $fatG,
            'fiber_g' => $fiberG,
            'methodology' => 'Mifflin-St Jeor general wellness estimate with conservative safety floor',
        ];
    }
}
