<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Food extends Model
{
    use HasUuids;

    protected $table = 'foods';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'source_id',
        'source_external_id',
        'name',
        'serving_g',
        'estimated_price_idr',
        'prep_time_min',
        'meal_categories_json',
        'dietary_tags_json',
        'verified_at',
        'ingredient_completeness',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'serving_g' => 'decimal:2',
            'estimated_price_idr' => 'integer',
            'prep_time_min' => 'integer',
            'meal_categories_json' => 'array',
            'dietary_tags_json' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FoodSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(FoodSource::class, 'source_id');
    }

    /**
     * @return HasMany<FoodIngredient, $this>
     */
    public function foodIngredients(): HasMany
    {
        return $this->hasMany(FoodIngredient::class, 'food_id');
    }

    /**
     * @return HasMany<FoodNutrient, $this>
     */
    public function foodNutrients(): HasMany
    {
        return $this->hasMany(FoodNutrient::class, 'food_id');
    }
}
