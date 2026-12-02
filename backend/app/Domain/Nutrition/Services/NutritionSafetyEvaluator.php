<?php

namespace App\Domain\Nutrition\Services;

use App\Models\Food;

class NutritionSafetyEvaluator
{
    /**
     * Deterministic safety evaluation.
     * Hard invariant: unknown or unverified ingredient/allergen metadata can NEVER be marked SAFE.
     *
     * @param  list<string>  $userAllergenCodes
     * @param  list<string>  $userHardDietaryRules
     * @return array{verdict: 'SAFE'|'UNSAFE'|'UNKNOWN', reasons: list<string>}
     */
    public function evaluate(Food $food, array $userAllergenCodes, array $userHardDietaryRules): array
    {
        $reasons = [];

        // 1. Check explicit allergen matches across all linked ingredients first
        $foodAllergenCodes = [];
        foreach ($food->foodIngredients as $fi) {
            if ($fi->ingredient === null) {
                continue;
            }
            foreach ($fi->ingredient->ingredientAllergens as $ia) {
                if ($ia->allergen !== null) {
                    $foodAllergenCodes[] = $ia->allergen->code;
                }
            }
        }
        $foodAllergenCodes = array_values(array_unique($foodAllergenCodes));

        $matchedAllergens = array_values(array_intersect($userAllergenCodes, $foodAllergenCodes));
        if ($matchedAllergens !== []) {
            return [
                'verdict' => 'UNSAFE',
                'reasons' => ['Contains or may contain restricted allergen(s): '.implode(', ', $matchedAllergens)],
            ];
        }

        // 2. Fail-closed on incomplete or unverified ingredient/allergen metadata
        if ($food->ingredient_completeness !== 'complete' || $food->verified_at === null) {
            return [
                'verdict' => 'UNKNOWN',
                'reasons' => ['Ingredient or allergen metadata is incomplete/unverified; cannot certify safe.'],
            ];
        }

        // 3. Enforce hard dietary rules
        $foodTags = is_array($food->dietary_tags_json) ? $food->dietary_tags_json : [];
        foreach ($userHardDietaryRules as $ruleCode) {
            if (! in_array($ruleCode, $foodTags, true)) {
                $reasons[] = "Does not verify hard dietary rule: {$ruleCode}";
            }
        }

        if ($reasons !== []) {
            return [
                'verdict' => 'UNSAFE',
                'reasons' => $reasons,
            ];
        }

        return [
            'verdict' => 'SAFE',
            'reasons' => [],
        ];
    }
}
