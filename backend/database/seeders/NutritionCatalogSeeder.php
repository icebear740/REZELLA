<?php

namespace Database\Seeders;

use App\Models\Allergen;
use App\Models\Food;
use App\Models\FoodIngredient;
use App\Models\FoodNutrient;
use App\Models\FoodSource;
use App\Models\Ingredient;
use App\Models\IngredientAllergen;
use App\Models\NutrientDefinition;
use Illuminate\Database\Seeder;

class NutritionCatalogSeeder extends Seeder
{
    /**
     * Idempotent curated seed dataset for MVP development and deterministic safety testing.
     */
    public function run(): void
    {
        $source = FoodSource::query()->updateOrCreate(
            ['name' => 'REZELLA Curated Dev Catalog (TKPI-aligned reference)'],
            [
                'license' => 'Internal Development Reference (Verify before production launch)',
                'url' => 'https://rezella.local/catalog-reference',
                'imported_at' => now()->utc(),
                'revision' => '2026.12-m4',
            ],
        );

        $nutrients = [
            ['code' => 'kcal', 'name' => 'Energy', 'unit' => 'kcal'],
            ['code' => 'protein_g', 'name' => 'Protein', 'unit' => 'g'],
            ['code' => 'carbs_g', 'name' => 'Carbohydrates', 'unit' => 'g'],
            ['code' => 'fat_g', 'name' => 'Fat', 'unit' => 'g'],
            ['code' => 'fiber_g', 'name' => 'Dietary Fiber', 'unit' => 'g'],
            ['code' => 'sodium_mg', 'name' => 'Sodium', 'unit' => 'mg'],
        ];

        $nutrientModels = [];
        foreach ($nutrients as $n) {
            $nutrientModels[$n['code']] = NutrientDefinition::query()->updateOrCreate(
                ['code' => $n['code']],
                ['name' => $n['name'], 'unit' => $n['unit']],
            );
        }

        $allergens = Allergen::query()->get()->keyBy('code');

        $ingredientDefs = [
            ['code' => 'white_rice', 'name' => 'Steamed White Rice', 'allergens' => []],
            ['code' => 'oats', 'name' => 'Rolled Oats', 'allergens' => []],
            ['code' => 'banana', 'name' => 'Banana', 'allergens' => []],
            ['code' => 'chicken_breast', 'name' => 'Chicken Breast', 'allergens' => []],
            ['code' => 'tempeh', 'name' => 'Tempeh', 'allergens' => ['soy']],
            ['code' => 'tofu', 'name' => 'Tofu', 'allergens' => ['soy']],
            ['code' => 'egg', 'name' => 'Chicken Egg', 'allergens' => ['egg']],
            ['code' => 'spinach', 'name' => 'Spinach', 'allergens' => []],
            ['code' => 'broccoli', 'name' => 'Broccoli', 'allergens' => []],
            ['code' => 'peanut_sauce', 'name' => 'Peanut Sauce', 'allergens' => ['peanut']],
            ['code' => 'salmon', 'name' => 'Salmon Fillet', 'allergens' => ['fish']],
            ['code' => 'shrimp', 'name' => 'Shrimp', 'allergens' => ['shellfish']],
            ['code' => 'greek_yogurt', 'name' => 'Plain Yogurt', 'allergens' => ['dairy']],
            ['code' => 'sweet_potato', 'name' => 'Steamed Sweet Potato', 'allergens' => []],
        ];

        $ingredientModels = [];
        foreach ($ingredientDefs as $def) {
            $ing = Ingredient::query()->updateOrCreate(
                ['taxonomy_code' => $def['code']],
                ['name' => $def['name']],
            );
            $ingredientModels[$def['code']] = $ing;

            foreach ($def['allergens'] as $allergenCode) {
                if (isset($allergens[$allergenCode])) {
                    IngredientAllergen::query()->updateOrCreate(
                        [
                            'ingredient_id' => $ing->id,
                            'allergen_id' => $allergens[$allergenCode]->id,
                        ],
                        ['evidence' => 'confirmed'],
                    );
                }
            }
        }

        $foods = [
            [
                'ext' => 'rz-oat-banana',
                'name' => 'Warm Banana Oat Bowl',
                'serving_g' => 250,
                'price' => 14000,
                'prep' => 10,
                'categories' => ['breakfast', 'snack'],
                'tags' => ['halal', 'no_pork', 'vegetarian', 'vegan', 'lactose_free', 'low_sugar'],
                'completeness' => 'complete',
                'verified' => true,
                'ingredients' => [['oats', 70], ['banana', 100]],
                'nutrients' => ['kcal' => 145, 'protein_g' => 4.2, 'carbs_g' => 27.0, 'fat_g' => 2.4, 'fiber_g' => 3.8, 'sodium_mg' => 15],
            ],
            [
                'ext' => 'rz-egg-spinach-rice',
                'name' => 'Scrambled Egg & Spinach Rice Bowl',
                'serving_g' => 280,
                'price' => 16000,
                'prep' => 12,
                'categories' => ['breakfast', 'lunch'],
                'tags' => ['halal', 'no_pork', 'vegetarian', 'lactose_free', 'low_sugar'],
                'completeness' => 'complete',
                'verified' => true,
                'ingredients' => [['white_rice', 150], ['egg', 90], ['spinach', 40]],
                'nutrients' => ['kcal' => 155, 'protein_g' => 6.8, 'carbs_g' => 21.5, 'fat_g' => 4.5, 'fiber_g' => 1.4, 'sodium_mg' => 180],
            ],
            [
                'ext' => 'rz-grilled-chicken-rice',
                'name' => 'Grilled Chicken Breast, Rice & Broccoli',
                'serving_g' => 340,
                'price' => 24000,
                'prep' => 20,
                'categories' => ['lunch', 'dinner'],
                'tags' => ['halal', 'no_pork', 'lactose_free', 'low_sugar'],
                'completeness' => 'complete',
                'verified' => true,
                'ingredients' => [['chicken_breast', 130], ['white_rice', 140], ['broccoli', 70]],
                'nutrients' => ['kcal' => 148, 'protein_g' => 13.5, 'carbs_g' => 16.0, 'fat_g' => 3.1, 'fiber_g' => 1.9, 'sodium_mg' => 210],
            ],
            [
                'ext' => 'rz-tempeh-rice-greens',
                'name' => 'Pan-Seared Tempeh, Rice & Spinach',
                'serving_g' => 320,
                'price' => 15000,
                'prep' => 15,
                'categories' => ['lunch', 'dinner'],
                'tags' => ['halal', 'no_pork', 'vegetarian', 'vegan', 'lactose_free', 'low_sugar'],
                'completeness' => 'complete',
                'verified' => true,
                'ingredients' => [['tempeh', 110], ['white_rice', 140], ['spinach', 70]],
                'nutrients' => ['kcal' => 160, 'protein_g' => 8.4, 'carbs_g' => 21.0, 'fat_g' => 4.8, 'fiber_g' => 3.2, 'sodium_mg' => 160],
            ],
            [
                'ext' => 'rz-salmon-sweet-potato',
                'name' => 'Baked Salmon, Sweet Potato & Broccoli',
                'serving_g' => 330,
                'price' => 38000,
                'prep' => 25,
                'categories' => ['lunch', 'dinner'],
                'tags' => ['halal', 'no_pork', 'lactose_free', 'low_sugar'],
                'completeness' => 'complete',
                'verified' => true,
                'ingredients' => [['salmon', 120], ['sweet_potato', 140], ['broccoli', 70]],
                'nutrients' => ['kcal' => 152, 'protein_g' => 11.2, 'carbs_g' => 14.5, 'fat_g' => 5.4, 'fiber_g' => 2.6, 'sodium_mg' => 140],
            ],
            [
                'ext' => 'rz-chicken-sweet-potato',
                'name' => 'Herb Chicken & Roasted Sweet Potato',
                'serving_g' => 320,
                'price' => 23000,
                'prep' => 20,
                'categories' => ['lunch', 'dinner'],
                'tags' => ['halal', 'no_pork', 'lactose_free', 'low_sugar'],
                'completeness' => 'complete',
                'verified' => true,
                'ingredients' => [['chicken_breast', 130], ['sweet_potato', 130], ['spinach', 60]],
                'nutrients' => ['kcal' => 136, 'protein_g' => 12.8, 'carbs_g' => 14.2, 'fat_g' => 2.8, 'fiber_g' => 2.4, 'sodium_mg' => 195],
            ],
            [
                'ext' => 'rz-gado-gado-peanut',
                'name' => 'Gado-Gado with Peanut Sauce',
                'serving_g' => 300,
                'price' => 18000,
                'prep' => 15,
                'categories' => ['lunch', 'dinner'],
                'tags' => ['halal', 'no_pork', 'vegetarian', 'lactose_free'],
                'completeness' => 'complete',
                'verified' => true,
                'ingredients' => [['spinach', 80], ['tofu', 80], ['egg', 60], ['peanut_sauce', 80]],
                'nutrients' => ['kcal' => 172, 'protein_g' => 7.6, 'carbs_g' => 13.5, 'fat_g' => 9.8, 'fiber_g' => 3.5, 'sodium_mg' => 260],
            ],
            [
                'ext' => 'rz-yogurt-banana-oats',
                'name' => 'Yogurt Banana Oat Parfait',
                'serving_g' => 240,
                'price' => 17000,
                'prep' => 5,
                'categories' => ['breakfast', 'snack'],
                'tags' => ['halal', 'no_pork', 'vegetarian', 'low_sugar'],
                'completeness' => 'complete',
                'verified' => true,
                'ingredients' => [['greek_yogurt', 120], ['banana', 80], ['oats', 40]],
                'nutrients' => ['kcal' => 128, 'protein_g' => 6.4, 'carbs_g' => 19.2, 'fat_g' => 2.7, 'fiber_g' => 2.5, 'sodium_mg' => 45],
            ],
            [
                'ext' => 'rz-street-noodle-unknown',
                'name' => 'Unverified Street Noodle Mix',
                'serving_g' => 300,
                'price' => 15000,
                'prep' => 10,
                'categories' => ['lunch', 'dinner'],
                'tags' => [],
                'completeness' => 'unknown',
                'verified' => false,
                'ingredients' => [],
                'nutrients' => ['kcal' => 190, 'protein_g' => 5.0, 'carbs_g' => 31.0, 'fat_g' => 5.2, 'fiber_g' => 1.1, 'sodium_mg' => 620],
            ],
        ];

        foreach ($foods as $item) {
            $food = Food::query()->updateOrCreate(
                [
                    'source_id' => $source->id,
                    'source_external_id' => $item['ext'],
                ],
                [
                    'name' => $item['name'],
                    'serving_g' => $item['serving_g'],
                    'estimated_price_idr' => $item['price'],
                    'prep_time_min' => $item['prep'],
                    'meal_categories_json' => $item['categories'],
                    'dietary_tags_json' => $item['tags'],
                    'verified_at' => $item['verified'] ? now()->utc() : null,
                    'ingredient_completeness' => $item['completeness'],
                ],
            );

            foreach ($item['ingredients'] as [$ingCode, $qty]) {
                FoodIngredient::query()->updateOrCreate(
                    [
                        'food_id' => $food->id,
                        'ingredient_id' => $ingredientModels[$ingCode]->id,
                    ],
                    [
                        'quantity_g' => $qty,
                        'completeness' => 'complete',
                    ],
                );
            }

            foreach ($item['nutrients'] as $nutCode => $amount) {
                FoodNutrient::query()->updateOrCreate(
                    [
                        'food_id' => $food->id,
                        'nutrient_id' => $nutrientModels[$nutCode]->id,
                    ],
                    [
                        'amount_per_100g' => $amount,
                        'quality_flag' => $item['verified'] ? 'verified' : 'unknown',
                    ],
                );
            }
        }
    }
}
