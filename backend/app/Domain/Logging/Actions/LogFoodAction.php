<?php

namespace App\Domain\Logging\Actions;

use App\Domain\Identity\Services\AuditLogger;
use App\Domain\Nutrition\Services\NutritionSnapshotBuilder;
use App\Models\Food;
use App\Models\FoodLog;
use App\Models\PlannedMeal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class LogFoodAction
{
    public function __construct(
        private readonly NutritionSnapshotBuilder $snapshotBuilder,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Record an actual food log without mutating any planned meal or plan version.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): FoodLog
    {
        $plannedMealId = isset($data['planned_meal_id']) && is_string($data['planned_meal_id'])
            ? $data['planned_meal_id']
            : null;

        if ($plannedMealId !== null) {
            $ownsPlannedMeal = PlannedMeal::query()
                ->whereKey($plannedMealId)
                ->whereHas('planVersion.mealPlan', fn ($q) => $q->where('user_id', $user->id))
                ->exists();

            if (! $ownsPlannedMeal) {
                throw ValidationException::withMessages([
                    'planned_meal_id' => ['The specified planned meal does not belong to your account.'],
                ]);
            }
        }

        $portionG = (float) $data['portion_g'];
        $eatenAt = isset($data['eaten_at'])
            ? CarbonImmutable::parse((string) $data['eaten_at'])->utc()
            : now()->utc();

        $foodId = isset($data['food_id']) && is_string($data['food_id']) ? $data['food_id'] : null;

        if ($foodId !== null) {
            $food = Food::query()
                ->with(['source', 'foodNutrients.nutrient'])
                ->findOrFail($foodId);

            // Always calculate catalog nutrition server-side; never trust client totals
            $snapshot = $this->snapshotBuilder->forPortion($food, $portionG);
            $source = $plannedMealId !== null ? 'planned_meal' : 'catalog';
            $customSnapshot = null;
        } else {
            $customName = trim((string) ($data['custom_name'] ?? ''));
            if ($customName === '') {
                throw ValidationException::withMessages([
                    'custom_name' => ['Provide either a catalog food_id or a custom_name.'],
                ]);
            }

            $source = 'custom';
            $customSnapshot = [
                'name' => $customName,
                'user_estimated' => true,
            ];
            $snapshot = [
                'food_name' => $customName,
                'portion_g' => round($portionG, 2),
                'kcal' => round((float) ($data['kcal'] ?? 0), 2),
                'protein_g' => round((float) ($data['protein_g'] ?? 0), 2),
                'carbs_g' => round((float) ($data['carbs_g'] ?? 0), 2),
                'fat_g' => round((float) ($data['fat_g'] ?? 0), 2),
                'fiber_g' => round((float) ($data['fiber_g'] ?? 0), 2),
                'sodium_mg' => 0.0,
                'source_name' => 'User custom entry (unverified estimate)',
                'source_revision' => 'custom',
            ];
        }

        $log = $user->foodLogs()->create([
            'planned_meal_id' => $plannedMealId,
            'food_id' => $foodId,
            'custom_food_snapshot_json' => $customSnapshot,
            'portion_g' => $portionG,
            'eaten_at' => $eatenAt,
            'nutrition_snapshot_json' => $snapshot,
            'source' => $source,
            'status' => 'logged',
        ]);

        $this->auditLogger->record(
            actorUserId: $user->id,
            entityType: 'food_log',
            entityId: $log->id,
            action: 'food_log.created',
            safeMetadata: ['source' => $source],
        );

        return $log;
    }
}
