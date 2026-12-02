<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Identity\Services\AuditLogger;
use App\Models\MealPlan;
use App\Models\PlanVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ApprovePlanVersionAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $user, MealPlan $mealPlan, int $versionNumber): PlanVersion
    {
        return DB::transaction(function () use ($user, $mealPlan, $versionNumber): PlanVersion {
            $lockedPlan = MealPlan::query()
                ->whereKey($mealPlan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $targetVersion = PlanVersion::query()
                ->where('meal_plan_id', $lockedPlan->id)
                ->where('version_number', $versionNumber)
                ->lockForUpdate()
                ->firstOrFail();

            if ($targetVersion->status !== 'draft') {
                throw new ConflictHttpException('Only draft plan versions can be approved.');
            }

            // Preserve history: supersede previous active version without mutating its planned meals or snapshot
            PlanVersion::query()
                ->where('meal_plan_id', $lockedPlan->id)
                ->where('status', 'active')
                ->where('id', '!=', $targetVersion->id)
                ->update(['status' => 'superseded']);

            $nowUtc = now()->utc();
            $targetVersion->status = 'active';
            $targetVersion->approved_at = $nowUtc;
            $targetVersion->save();

            $lockedPlan->active_version_id = $targetVersion->id;
            $lockedPlan->status = 'active';
            $lockedPlan->save();

            $this->auditLogger->record(
                actorUserId: $user->id,
                entityType: 'plan_version',
                entityId: $targetVersion->id,
                action: 'plan.version_approved',
                safeMetadata: [
                    'meal_plan_id' => $lockedPlan->id,
                    'version_number' => $targetVersion->version_number,
                ],
            );

            return $targetVersion->refresh()->load(['mealPlan', 'plannedMeals.food']);
        });
    }
}
