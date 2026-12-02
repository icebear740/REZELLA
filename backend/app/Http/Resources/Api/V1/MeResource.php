<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class MeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->profile;

        return [
            'id' => $this->id,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->utc()->toIso8601String(),
            'status' => $this->status,
            'created_at' => $this->created_at?->utc()->toIso8601String(),
            'profile' => $profile ? [
                'id' => $profile->id,
                'display_name' => $profile->display_name,
                'birth_date' => $profile->birth_date?->toDateString(),
                'height_cm' => $profile->height_cm !== null ? (string) $profile->height_cm : null,
                'timezone' => $profile->timezone,
                'updated_at' => $profile->updated_at?->utc()->toIso8601String(),
            ] : null,
        ];
    }
}
