<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodNutrient extends Model
{
    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'food_id',
        'nutrient_id',
        'amount_per_100g',
        'quality_flag',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_per_100g' => 'decimal:3',
        ];
    }

    /**
     * @return BelongsTo<Food, $this>
     */
    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class, 'food_id');
    }

    /**
     * @return BelongsTo<NutrientDefinition, $this>
     */
    public function nutrient(): BelongsTo
    {
        return $this->belongsTo(NutrientDefinition::class, 'nutrient_id');
    }
}
