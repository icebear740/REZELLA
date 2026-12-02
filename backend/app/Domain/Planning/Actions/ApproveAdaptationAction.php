<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Identity\Services\AuditLogger;
use App\Models\AdaptationAction;
use App\Models\MealPlan;
use App\Models\PlanVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ApproveAdaptationAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $user, AdaptationAction $adaptation): PlanVersion
    {
        return DB::transaction(function () use ($user, $adaptation): PlanVersion {
            $lockedAction = AdaptationAction::query()
                ->whereKey($adaptation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAction->status !== 'proposed') {
                throw new ConflictHttpException('This adaptation proposal has already been processed.');
            }

            $fromVersion = PlanVersion::query()
                ->whereKey($lockedAction->from_plan_version_id)
                ->with('plannedMeals')
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPlan = MealPlan::query()
                ->whereKey($fromVersion->meal_plan_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPlan->active_version_id !== $fromVersion->id) {
                throw new ConflictHttpException('Active plan version changed since this adaptation was proposed.');
            }

            $nextVersionNumber = (int) (PlanVersion::query()
                ->where('meal_plan_id', $lockedPlan->id)
                ->max('version_number') ?? 0) + 1;

            $nowUtc = now()->utc();

            // Create new immutable version cloning all meals and substituting the target meal
            $newVersion = $lockedPlan->versions()->create([
                'version_number' => $nextVersionNumber,
                'assessment_id' => $fromVersion->assessment_id,
                'status' => 'active',
                'nutrition_snapshot_json' => $fromVersion->nutrition_snapshot_json,
                'approved_at' => $nowUtc,
            ]);

            $proposal = $lockedAction->proposal_json;
            $targetPlannedMealId = (string) ($proposal['planned_meal_id'] ?? '');

            foreach ($fromVersion->plannedMeals as $meal) {
                if ($meal->id === $targetPlannedMealId) {
                    $newVersion->plannedMeals()->create([
                        'planned_for' => $meal->planned_for->toDateString(),
                        'meal_type' => $meal->meal_type,
                        'food_id' => (string) $proposal['to_food_id'],
                        'portion_g' => (float) $proposal['to_portion_g'],
                        'nutrition_snapshot_json' => $proposal['to_snapshot'],
                        'notes' => 'Substituted via approved adaptation',
                    ]);
                } else {
                    $newVersion->plannedMeals()->create([
                        'planned_for' => $meal->planned_for->toDateString(),
                        'meal_type' => $meal->meal_type,
                        'food_id' => $meal->food_id,
                        'portion_g' => (float) $meal->portion_g,
                        'nutrition_snapshot_json' => $meal->nutrition_snapshot_json,
                        'notes' => $meal->notes,
                    ]);
                }
            }

            // Supersede prior active version without mutating it
            $fromVersion->status = 'superseded';
            $fromVersion->save();

            $lockedPlan->active_version_id = $newVersion->id;
            $lockedPlan->status = 'active';
            $lockedPlan->save();

            $lockedAction->to_plan_version_id = $newVersion->id;
            $lockedAction->status = 'approved';
            $lockedAction->approved_at = $nowUtc;
            $lockedAction->save();

            $this->auditLogger->record(
                actorUserId: $user->id,
                entityType: 'adaptation_action',
                entityId: $lockedAction->id,
                action: 'adaptation.approved',
                safeMetadata: [
                    'from_version' => $fromVersion->version_number,
                    'to_version' => $newVersion->version_number,
                    'reason_code' => $lockedAction->reason_code,
                ],
            );

            return $newVersion->load(['mealPlan', 'plannedMeals.food']);
        });
    }
}
