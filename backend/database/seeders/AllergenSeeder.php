<?php

namespace Database\Seeders;

use App\Models\Allergen;
use Illuminate\Database\Seeder;

class AllergenSeeder extends Seeder
{
    /**
     * Idempotent controlled allergen vocabulary seed.
     */
    public function run(): void
    {
        $allergens = [
            ['code' => 'peanut', 'name' => 'Peanut'],
            ['code' => 'tree_nut', 'name' => 'Tree Nuts'],
            ['code' => 'dairy', 'name' => 'Dairy / Milk'],
            ['code' => 'egg', 'name' => 'Egg'],
            ['code' => 'soy', 'name' => 'Soy'],
            ['code' => 'wheat_gluten', 'name' => 'Wheat / Gluten'],
            ['code' => 'fish', 'name' => 'Fish'],
            ['code' => 'shellfish', 'name' => 'Shellfish'],
            ['code' => 'sesame', 'name' => 'Sesame'],
        ];

        foreach ($allergens as $item) {
            Allergen::query()->updateOrCreate(
                ['code' => $item['code']],
                ['name' => $item['name']],
            );
        }
    }
}
