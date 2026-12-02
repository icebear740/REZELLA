<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Nutrition\Services\NutritionSafetyEvaluator;
use App\Domain\Nutrition\Services\NutritionSnapshotBuilder;
use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FoodController extends Controller
{
    public function __construct(
        private readonly NutritionSafetyEvaluator $safetyEvaluator,
        private readonly NutritionSnapshotBuilder $snapshotBuilder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $queryText = is_string($request->query('query')) ? trim($request->query('query')) : '';

        [$userAllergens, $userHardRules] = $this->loadUserConstraints($user);

        $foods = Food::query()
            ->with(['source', 'foodIngredients.ingredient.ingredientAllergens.allergen', 'foodNutrients.nutrient'])
            ->when($queryText !== '', fn ($q) => $q->where('name', 'like', '%'.$queryText.'%'))
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->map(function (Food $food) use ($userAllergens, $userHardRules): array {
                $safety = $this->safetyEvaluator->evaluate($food, $userAllergens, $userHardRules);
                $servingSnapshot = $this->snapshotBuilder->forPortion($food, (float) $food->serving_g);

                return [
                    'id' => $food->id,
                    'name' => $food->name,
                    'serving_g' => (float) $food->serving_g,
                    'estimated_price_idr' => $food->estimated_price_idr,
                    'prep_time_min' => $food->prep_time_min,
                    'meal_categories' => $food->meal_categories_json ?? [],
                    'dietary_tags' => $food->dietary_tags_json ?? [],
                    'ingredient_completeness' => $food->ingredient_completeness,
                    'verified' => $food->verified_at !== null,
                    'safety' => $safety,
                    'serving_nutrition' => $servingSnapshot,
                    'source' => [
                        'name' => $food->source?->name,
                        'revision' => $food->source?->revision,
                    ],
                ];
            })
            ->values();

        return response()->json([
            'foods' => $foods,
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function show(Request $request, Food $food): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        [$userAllergens, $userHardRules] = $this->loadUserConstraints($user);

        $food->load(['source', 'foodIngredients.ingredient.ingredientAllergens.allergen', 'foodNutrients.nutrient']);
        $safety = $this->safetyEvaluator->evaluate($food, $userAllergens, $userHardRules);

        return response()->json([
            'food' => [
                'id' => $food->id,
                'name' => $food->name,
                'serving_g' => (float) $food->serving_g,
                'estimated_price_idr' => $food->estimated_price_idr,
                'prep_time_min' => $food->prep_time_min,
                'meal_categories' => $food->meal_categories_json ?? [],
                'dietary_tags' => $food->dietary_tags_json ?? [],
                'ingredient_completeness' => $food->ingredient_completeness,
                'verified' => $food->verified_at !== null,
                'safety' => $safety,
                'nutrients_per_100g' => $food->foodNutrients->map(fn ($fn): array => [
                    'code' => $fn->nutrient?->code,
                    'name' => $fn->nutrient?->name,
                    'unit' => $fn->nutrient?->unit,
                    'amount' => (float) $fn->amount_per_100g,
                    'quality_flag' => $fn->quality_flag,
                ])->values(),
                'ingredients' => $food->foodIngredients->map(fn ($fi): array => [
                    'name' => $fi->ingredient?->name,
                    'quantity_g' => $fi->quantity_g !== null ? (float) $fi->quantity_g : null,
                    'allergens' => $fi->ingredient?->ingredientAllergens->map(fn ($ia) => $ia->allergen?->code)->filter()->values() ?? [],
                ])->values(),
                'source' => [
                    'name' => $food->source?->name,
                    'license' => $food->source?->license,
                    'revision' => $food->source?->revision,
                ],
            ],
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function loadUserConstraints(User $user): array
    {
        $allergens = $user->allergies()
            ->with('allergen')
            ->get()
            ->map(fn ($ua) => $ua->allergen?->code)
            ->filter(fn ($code) => is_string($code))
            ->values()
            ->all();

        $hardRules = $user->dietaryRules()
            ->where('is_hard_constraint', true)
            ->pluck('rule_code')
            ->filter(fn ($code) => is_string($code))
            ->values()
            ->all();

        return [$allergens, $hardRules];
    }
}
