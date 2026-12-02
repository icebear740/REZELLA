<?php

namespace App\Domain\Identity\Services;

use App\Models\AuditEvent;

class AuditLogger
{
    /**
     * Record a security/domain audit event.
     * Never pass passwords, tokens, secrets, or raw health/medical content in $safeMetadata.
     *
     * @param  array<string, scalar|null>  $safeMetadata
     */
    public function record(
        ?string $actorUserId,
        string $entityType,
        string $entityId,
        string $action,
        array $safeMetadata = [],
    ): AuditEvent {
        return AuditEvent::query()->create([
            'actor_user_id' => $actorUserId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'safe_metadata_json' => $safeMetadata === [] ? null : $safeMetadata,
        ]);
    }
}
