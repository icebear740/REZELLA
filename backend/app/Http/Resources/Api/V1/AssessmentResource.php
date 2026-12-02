<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Assessment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Assessment
 */
class AssessmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $answers = [];
        foreach ($this->answers as $answer) {
            $answers[$answer->question_key] = $answer->answer_json['value'] ?? null;
        }

        return [
            'id' => $this->id,
            'version' => $this->version,
            'status' => $this->status,
            'confirmed_at' => $this->confirmed_at?->utc()->toIso8601String(),
            'consent_accepted_at' => $this->consent_accepted_at?->utc()->toIso8601String(),
            'answers' => $answers,
            'snapshot' => $this->snapshot_json,
            'created_at' => $this->created_at?->utc()->toIso8601String(),
            'updated_at' => $this->updated_at?->utc()->toIso8601String(),
        ];
    }
}
