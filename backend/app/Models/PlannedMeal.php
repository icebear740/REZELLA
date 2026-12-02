<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedMeal extends Model
{
    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'plan_version_id',
        'planned_for',
        'meal_type',
        'food_id',
        'portion_g',
        'nutrition_snapshot_json',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_for' => 'date',
            'portion_g' => 'decimal:2',
            'nutrition_snapshot_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<PlanVersion, $this>
     */
    public function planVersion(): BelongsTo
    {
        return $this->belongsTo(PlanVersion::class);
    }

    /**
     * @return BelongsTo<Food, $this>
     */
    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class, 'food_id');
    }
}
