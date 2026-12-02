<?php

namespace App\Domain\Assessment\Actions;

use App\Domain\Identity\Services\AuditLogger;
use App\Models\Assessment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateAssessmentDraftAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $user): Assessment
    {
        return DB::transaction(function () use ($user): Assessment {
            $existingDraft = Assessment::query()
                ->where('user_id', $user->id)
                ->where('status', 'draft')
                ->lockForUpdate()
                ->latest('version')
                ->first();

            if ($existingDraft !== null) {
                return $existingDraft->load('answers');
            }

            $latestVersion = (int) (Assessment::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->max('version') ?? 0);

            $assessment = $user->assessments()->create([
                'version' => $latestVersion + 1,
                'status' => 'draft',
            ]);

            $this->auditLogger->record(
                actorUserId: $user->id,
                entityType: 'assessment',
                entityId: $assessment->id,
                action: 'assessment.draft_created',
                safeMetadata: ['version' => $assessment->version],
            );

            return $assessment->load('answers');
        });
    }
}
