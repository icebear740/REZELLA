<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'taxonomy_code',
    ];

    /**
     * @return HasMany<IngredientAllergen, $this>
     */
    public function ingredientAllergens(): HasMany
    {
        return $this->hasMany(IngredientAllergen::class);
    }
}
