<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodLog extends Model
{
    use HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'logged',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'planned_meal_id',
        'food_id',
        'custom_food_snapshot_json',
        'portion_g',
        'eaten_at',
        'nutrition_snapshot_json',
        'source',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'custom_food_snapshot_json' => 'array',
            'portion_g' => 'decimal:2',
            'eaten_at' => 'datetime',
            'nutrition_snapshot_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Food, $this>
     */
    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class, 'food_id');
    }

    /**
     * @return BelongsTo<PlannedMeal, $this>
     */
    public function plannedMeal(): BelongsTo
    {
        return $this->belongsTo(PlannedMeal::class, 'planned_meal_id');
    }
}
