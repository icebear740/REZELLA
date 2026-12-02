<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1'],
            'answers.goal_type' => ['sometimes', 'string', Rule::in(['maintain', 'fat_loss', 'muscle_gain', 'energy_balance'])],
            'answers.current_weight_kg' => ['sometimes', 'numeric', 'min:25', 'max:350'],
            'answers.target_weight_kg' => ['sometimes', 'nullable', 'numeric', 'min:25', 'max:350'],
            'answers.height_cm' => ['sometimes', 'numeric', 'min:100', 'max:250'],
            'answers.activity_level' => ['sometimes', 'string', Rule::in(['sedentary', 'light', 'moderate', 'active'])],
            'answers.meals_per_day' => ['sometimes', 'integer', 'min:2', 'max:6'],
            'answers.cooking_time_min' => ['sometimes', 'integer', 'min:0', 'max:180'],
            'answers.daily_budget_idr' => ['sometimes', 'integer', 'min:10000', 'max:5000000'],
            'answers.allergen_codes' => ['sometimes', 'array'],
            'answers.allergen_codes.*' => ['string', 'max:64'],
            'answers.dietary_rules' => ['sometimes', 'array'],
            'answers.dietary_rules.*' => ['string', Rule::in(['halal', 'vegetarian', 'vegan', 'no_pork', 'lactose_free', 'low_sugar'])],
        ];
    }
}
