<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Services\AuditLogger;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateProfileAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function execute(User $actor, Profile $profile, array $attributes): Profile
    {
        return DB::transaction(function () use ($actor, $profile, $attributes): Profile {
            $profile->fill($attributes);
            $profile->save();

            $this->auditLogger->record(
                actorUserId: $actor->id,
                entityType: 'profile',
                entityId: $profile->id,
                action: 'profile.updated',
                safeMetadata: [
                    'updated_fields' => implode(',', array_keys($attributes)),
                ],
            );

            return $profile->refresh();
        });
    }
}
