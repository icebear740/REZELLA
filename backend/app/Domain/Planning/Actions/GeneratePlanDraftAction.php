<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Identity\Services\AuditLogger;
use App\Domain\Nutrition\Services\NutritionSafetyEvaluator;
use App\Domain\Nutrition\Services\NutritionSnapshotBuilder;
use App\Domain\Nutrition\Services\TargetCalculator;
use App\Models\Assessment;
use App\Models\Food;
use App\Models\MealPlan;
use App\Models\PlanVersion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GeneratePlanDraftAction
{
    public function __construct(
        private readonly NutritionSafetyEvaluator $safetyEvaluator,
        private readonly TargetCalculator $targetCalculator,
        private readonly NutritionSnapshotBuilder $snapshotBuilder,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $user, ?string $startDate = null, int $days = 7): PlanVersion
    {
        $assessment = Assessment::query()
            ->where('user_id', $user->id)
            ->where('status', 'confirmed')
            ->latest('version')
            ->first();

        if ($assessment === null || ! is_array($assessment->snapshot_json)) {
            throw ValidationException::withMessages([
                'assessment' => ['Please complete and confirm your assessment before generating a meal plan.'],
            ]);
        }

        $userAllergens = $user->allergies()
            ->with('allergen')
            ->get()
            ->map(fn ($ua) => $ua->allergen?->code)
            ->filter(fn ($code) => is_string($code))
            ->values()
            ->all();

        $userHardRules = $user->dietaryRules()
            ->where('is_hard_constraint', true)
            ->pluck('rule_code')
            ->filter(fn ($code) => is_string($code))
            ->values()
            ->all();

        $foods = Food::query()
            ->with(['source', 'foodIngredients.ingredient.ingredientAllergens.allergen', 'foodNutrients.nutrient'])
            ->get();

        $safeFoods = $foods->filter(function (Food $food) use ($userAllergens, $userHardRules): bool {
            return $this->safetyEvaluator->evaluate($food, $userAllergens, $userHardRules)['verdict'] === 'SAFE';
        })->values();

        if ($safeFoods->isEmpty()) {
            throw ValidationException::withMessages([
                'catalog' => ['No verified catalog foods currently satisfy all of your hard allergy and dietary constraints.'],
            ]);
        }

        $targets = $this->targetCalculator->calculateFromSnapshot($assessment->snapshot_json);
        $start = $startDate ? CarbonImmutable::parse($startDate) : CarbonImmutable::today();
        $end = $start->addDays(max(1, $days) - 1);

        $breakfastPool = $safeFoods->filter(fn (Food $f) => in_array('breakfast', $f->meal_categories_json ?? [], true))->values();
        $mainPool = $safeFoods->filter(fn (Food $f) => in_array('lunch', $f->meal_categories_json ?? [], true) || in_array('dinner', $f->meal_categories_json ?? [], true))->values();

        if ($breakfastPool->isEmpty()) {
            $breakfastPool = $safeFoods;
        }
        if ($mainPool->isEmpty()) {
            $mainPool = $safeFoods;
        }

        return DB::transaction(function () use ($user, $assessment, $targets, $start, $end, $days, $breakfastPool, $mainPool, $userAllergens, $userHardRules): PlanVersion {
            $mealPlan = MealPlan::query()
                ->where('user_id', $user->id)
                ->whereIn('status', ['active', 'draft'])
                ->lockForUpdate()
                ->latest('created_at')
                ->first();

            if ($mealPlan === null) {
                $mealPlan = $user->mealPlans()->create([
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'status' => 'draft',
                ]);
            }

            $nextVersionNumber = (int) (PlanVersion::query()
                ->where('meal_plan_id', $mealPlan->id)
                ->lockForUpdate()
                ->max('version_number') ?? 0) + 1;

            $planVersion = $mealPlan->versions()->create([
                'version_number' => $nextVersionNumber,
                'assessment_id' => $assessment->id,
                'status' => 'draft',
                'nutrition_snapshot_json' => [
                    'targets' => $targets,
                    'applied_allergen_exclusions' => $userAllergens,
                    'applied_dietary_rules' => $userHardRules,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                ],
            ]);

            for ($dayIndex = 0; $dayIndex < $days; $dayIndex++) {
                $dateStr = $start->addDays($dayIndex)->toDateString();

                $slots = [
                    ['breakfast', $breakfastPool[$dayIndex % $breakfastPool->count()]],
                    ['lunch', $mainPool[$dayIndex % $mainPool->count()]],
                    ['dinner', $mainPool[($dayIndex + 1) % $mainPool->count()]],
                ];

                foreach ($slots as [$mealType, $food]) {
                    /** @var Food $food */
                    $portionG = (float) $food->serving_g;
                    $mealSnapshot = $this->snapshotBuilder->forPortion($food, $portionG);

                    $planVersion->plannedMeals()->create([
                        'planned_for' => $dateStr,
                        'meal_type' => $mealType,
                        'food_id' => $food->id,
                        'portion_g' => $portionG,
                        'nutrition_snapshot_json' => $mealSnapshot,
                    ]);
                }
            }

            $this->auditLogger->record(
                actorUserId: $user->id,
                entityType: 'plan_version',
                entityId: $planVersion->id,
                action: 'plan.draft_generated',
                safeMetadata: [
                    'meal_plan_id' => $mealPlan->id,
                    'version_number' => $planVersion->version_number,
                    'days' => $days,
                ],
            );

            return $planVersion->load(['mealPlan', 'plannedMeals.food']);
        });
    }
}
