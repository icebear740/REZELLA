<?php

namespace App\Domain\Assessment\Actions;

use App\Domain\Identity\Services\AuditLogger;
use App\Models\Allergen;
use App\Models\Assessment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ConfirmAssessmentAction
{
    private const REQUIRED_KEYS = [
        'goal_type' => 'Select a primary nutrition goal before confirming.',
        'current_weight_kg' => 'Enter your current weight (kg) before confirming.',
        'height_cm' => 'Enter your height (cm) before confirming.',
        'activity_level' => 'Select your daily activity level before confirming.',
        'meals_per_day' => 'Select how many meals per day fit your routine.',
        'daily_budget_idr' => 'Enter an approximate daily food budget (IDR).',
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $user, Assessment $assessment, bool $consentAccepted): Assessment
    {
        if (! $consentAccepted) {
            throw ValidationException::withMessages([
                'consent_accepted' => ['Please confirm your wellness consent before locking your assessment snapshot.'],
            ]);
        }

        return DB::transaction(function () use ($user, $assessment): Assessment {
            $locked = Assessment::query()
                ->whereKey($assessment->id)
                ->lockForUpdate()
                ->with('answers')
                ->firstOrFail();

            if ($locked->status !== 'draft') {
                throw new ConflictHttpException('This assessment has already been confirmed or superseded.');
            }

            /** @var array<string, mixed> $answerMap */
            $answerMap = [];
            foreach ($locked->answers as $answer) {
                $answerMap[$answer->question_key] = $answer->answer_json['value'] ?? null;
            }

            $missingErrors = [];
            foreach (self::REQUIRED_KEYS as $key => $guidance) {
                $val = $answerMap[$key] ?? null;
                if ($val === null || $val === '') {
                    $missingErrors[$key] = [$guidance];
                }
            }

            if ($missingErrors !== []) {
                throw ValidationException::withMessages($missingErrors);
            }

            $allergenCodes = array_values(array_unique(array_filter(
                is_array($answerMap['allergen_codes'] ?? null) ? $answerMap['allergen_codes'] : [],
                'is_string',
            )));

            $allergens = $allergenCodes === []
                ? collect()
                : Allergen::query()->whereIn('code', $allergenCodes)->get();

            if ($allergens->count() !== count($allergenCodes)) {
                throw ValidationException::withMessages([
                    'allergen_codes' => ['One or more selected allergens are not recognized in the canonical catalog.'],
                ]);
            }

            $dietaryRules = array_values(array_unique(array_filter(
                is_array($answerMap['dietary_rules'] ?? null) ? $answerMap['dietary_rules'] : [],
                'is_string',
            )));

            // Supersede prior confirmed assessments without overwriting their historical snapshots
            Assessment::query()
                ->where('user_id', $user->id)
                ->where('status', 'confirmed')
                ->where('id', '!=', $locked->id)
                ->update(['status' => 'superseded']);

            // Sync hard constraints to user tables
            $user->allergies()->delete();
            foreach ($allergens as $allergen) {
                $user->allergies()->create([
                    'allergen_id' => $allergen->id,
                ]);
            }

            $user->dietaryRules()->delete();
            foreach ($dietaryRules as $ruleCode) {
                $user->dietaryRules()->create([
                    'rule_code' => $ruleCode,
                    'is_hard_constraint' => true,
                ]);
            }

            // Update profile height & record goal + initial immutable measurement
            $nowUtc = now()->utc();
            if ($user->profile !== null) {
                $user->profile->height_cm = (string) $answerMap['height_cm'];
                $user->profile->save();
            }

            $user->goals()->where('status', 'active')->update(['status' => 'superseded']);
            $user->goals()->create([
                'type' => (string) $answerMap['goal_type'],
                'target_weight_kg' => isset($answerMap['target_weight_kg']) && $answerMap['target_weight_kg'] !== null
                    ? (string) $answerMap['target_weight_kg']
                    : null,
                'effective_from' => $nowUtc->toDateString(),
                'status' => 'active',
            ]);

            $user->measurements()->create([
                'weight_kg' => (string) $answerMap['current_weight_kg'],
                'measured_at' => $nowUtc,
            ]);

            $snapshot = [
                'version' => $locked->version,
                'confirmed_at' => $nowUtc->toIso8601String(),
                'goal_type' => $answerMap['goal_type'],
                'current_weight_kg' => (float) $answerMap['current_weight_kg'],
                'target_weight_kg' => isset($answerMap['target_weight_kg']) && $answerMap['target_weight_kg'] !== null
                    ? (float) $answerMap['target_weight_kg']
                    : null,
                'height_cm' => (float) $answerMap['height_cm'],
                'activity_level' => $answerMap['activity_level'],
                'meals_per_day' => (int) $answerMap['meals_per_day'],
                'cooking_time_min' => isset($answerMap['cooking_time_min']) ? (int) $answerMap['cooking_time_min'] : 30,
                'daily_budget_idr' => (int) $answerMap['daily_budget_idr'],
                'allergen_codes' => $allergenCodes,
                'dietary_rules' => $dietaryRules,
            ];

            $locked->status = 'confirmed';
            $locked->confirmed_at = $nowUtc;
            $locked->consent_accepted_at = $nowUtc;
            $locked->snapshot_json = $snapshot;
            $locked->save();

            $this->auditLogger->record(
                actorUserId: $user->id,
                entityType: 'assessment',
                entityId: $locked->id,
                action: 'assessment.confirmed',
                safeMetadata: [
                    'version' => $locked->version,
                    'allergen_count' => count($allergenCodes),
                    'dietary_rule_count' => count($dietaryRules),
                ],
            );

            return $locked->refresh()->load('answers');
        });
    }
}
