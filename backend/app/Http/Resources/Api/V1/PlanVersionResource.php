<?php

namespace App\Http\Resources\Api\V1;

use App\Models\PlanVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PlanVersion
 */
class PlanVersionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'meal_plan_id' => $this->meal_plan_id,
            'version_number' => $this->version_number,
            'assessment_id' => $this->assessment_id,
            'status' => $this->status,
            'approved_at' => $this->approved_at?->utc()->toIso8601String(),
            'nutrition_snapshot' => $this->nutrition_snapshot_json,
            'created_at' => $this->created_at?->utc()->toIso8601String(),
            'meals' => $this->relationLoaded('plannedMeals')
                ? $this->plannedMeals
                    ->sortBy(['planned_for', 'meal_type'])
                    ->values()
                    ->map(fn ($meal): array => [
                        'id' => $meal->id,
                        'planned_for' => $meal->planned_for->toDateString(),
                        'meal_type' => $meal->meal_type,
                        'food_id' => $meal->food_id,
                        'portion_g' => (float) $meal->portion_g,
                        'nutrition_snapshot' => $meal->nutrition_snapshot_json,
                        'notes' => $meal->notes,
                    ])
                    ->all()
                : [],
        ];
    }
}
