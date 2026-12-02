<?php

namespace App\Domain\Nutrition\Services;

use App\Models\Food;

class NutritionSnapshotBuilder
{
    /**
     * Compute an immutable nutrition snapshot for a given food and portion (in grams).
     *
     * @return array{food_name: string, portion_g: float, kcal: float, protein_g: float, carbs_g: float, fat_g: float, fiber_g: float, sodium_mg: float, source_name: string, source_revision: string}
     */
    public function forPortion(Food $food, float $portionG): array
    {
        $factor = $portionG / 100.0;
        $values = [
            'kcal' => 0.0,
            'protein_g' => 0.0,
            'carbs_g' => 0.0,
            'fat_g' => 0.0,
            'fiber_g' => 0.0,
            'sodium_mg' => 0.0,
        ];

        foreach ($food->foodNutrients as $fn) {
            $code = $fn->nutrient?->code;
            if ($code !== null && array_key_exists($code, $values)) {
                $values[$code] = round(((float) $fn->amount_per_100g) * $factor, 2);
            }
        }

        return [
            'food_name' => $food->name,
            'portion_g' => round($portionG, 2),
            'kcal' => $values['kcal'],
            'protein_g' => $values['protein_g'],
            'carbs_g' => $values['carbs_g'],
            'fat_g' => $values['fat_g'],
            'fiber_g' => $values['fiber_g'],
            'sodium_mg' => $values['sodium_mg'],
            'source_name' => $food->source?->name ?? 'Unknown source',
            'source_revision' => $food->source?->revision ?? 'unknown',
        ];
    }
}
