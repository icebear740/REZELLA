<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Nutrition\Services\NutritionSafetyEvaluator;
use App\Domain\Nutrition\Services\NutritionSnapshotBuilder;
use App\Models\AdaptationAction;
use App\Models\Food;
use App\Models\MealPlan;
use App\Models\PlannedMeal;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ProposeMealSubstitutionAction
{
    public function __construct(
        private readonly NutritionSafetyEvaluator $safetyEvaluator,
        private readonly NutritionSnapshotBuilder $snapshotBuilder,
    ) {}

    public function execute(
        User $user,
        MealPlan $mealPlan,
        string $plannedMealId,
        string $replacementFoodId,
        ?float $portionG,
        string $reasonCode,
    ): AdaptationAction {
        $activeVersion = $mealPlan->activeVersion;
        if ($activeVersion === null || $activeVersion->status !== 'active') {
            throw new ConflictHttpException('Approve an active meal plan version before proposing adaptations.');
        }

        /** @var PlannedMeal|null $plannedMeal */
        $plannedMeal = PlannedMeal::query()
            ->where('id', $plannedMealId)
            ->where('plan_version_id', $activeVersion->id)
            ->first();

        if ($plannedMeal === null) {
            throw ValidationException::withMessages([
                'planned_meal_id' => ['The specified planned meal does not belong to the active plan version.'],
            ]);
        }

        $replacementFood = Food::query()
            ->with(['source', 'foodIngredients.ingredient.ingredientAllergens.allergen', 'foodNutrients.nutrient'])
            ->findOrFail($replacementFoodId);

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

        $safety = $this->safetyEvaluator->evaluate($replacementFood, $userAllergens, $userHardRules);
        if ($safety['verdict'] !== 'SAFE') {
            throw ValidationException::withMessages([
                'replacement_food_id' => [
                    "Replacement food blocked ({$safety['verdict']}): ".implode('; ', $safety['reasons']),
                ],
            ]);
        }

        $finalPortion = $portionG ?? (float) $replacementFood->serving_g;
        $newSnapshot = $this->snapshotBuilder->forPortion($replacementFood, $finalPortion);

        return AdaptationAction::query()->create([
            'user_id' => $user->id,
            'from_plan_version_id' => $activeVersion->id,
            'reason_code' => $reasonCode,
            'status' => 'proposed',
            'proposal_json' => [
                'planned_meal_id' => $plannedMeal->id,
                'planned_for' => $plannedMeal->planned_for->toDateString(),
                'meal_type' => $plannedMeal->meal_type,
                'from_food_id' => $plannedMeal->food_id,
                'from_snapshot' => $plannedMeal->nutrition_snapshot_json,
                'to_food_id' => $replacementFood->id,
                'to_portion_g' => $finalPortion,
                'to_snapshot' => $newSnapshot,
                'safety_verdict' => $safety['verdict'],
            ],
        ]);
    }
}
