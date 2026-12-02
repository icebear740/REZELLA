<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountPrivacyController extends Controller
{
    public function export(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load([
            'profile',
            'goals',
            'measurements',
            'allergies.allergen',
            'dietaryRules',
            'assessments',
            'mealPlans.versions',
            'foodLogs',
        ]);

        $auditLogger->record(
            actorUserId: $user->id,
            entityType: 'user',
            entityId: $user->id,
            action: 'account.exported',
        );

        return response()->json([
            'exported_at' => now()->utc()->toIso8601String(),
            'account' => [
                'id' => $user->id,
                'email' => $user->email,
                'status' => $user->status,
                'created_at' => $user->created_at?->utc()->toIso8601String(),
            ],
            'profile' => $user->profile ? [
                'display_name' => $user->profile->display_name,
                'birth_date' => $user->profile->birth_date?->toDateString(),
                'height_cm' => $user->profile->height_cm,
                'timezone' => $user->profile->timezone,
            ] : null,
            'allergies' => $user->allergies->map(fn ($a) => $a->allergen?->code)->filter()->values(),
            'dietary_rules' => $user->dietaryRules->map(fn ($r): array => [
                'rule_code' => $r->rule_code,
                'is_hard_constraint' => $r->is_hard_constraint,
            ])->values(),
            'goals' => $user->goals->map(fn ($g): array => [
                'type' => $g->type,
                'target_weight_kg' => $g->target_weight_kg,
                'effective_from' => $g->effective_from?->toDateString(),
                'status' => $g->status,
            ])->values(),
            'measurements' => $user->measurements->map(fn ($m): array => [
                'weight_kg' => $m->weight_kg,
                'measured_at' => $m->measured_at?->utc()->toIso8601String(),
            ])->values(),
            'assessments' => $user->assessments->map(fn ($a): array => [
                'version' => $a->version,
                'status' => $a->status,
                'confirmed_at' => $a->confirmed_at?->utc()->toIso8601String(),
                'snapshot' => $a->snapshot_json,
            ])->values(),
            'food_logs' => $user->foodLogs->where('status', 'logged')->map(fn ($l): array => [
                'eaten_at' => $l->eaten_at?->utc()->toIso8601String(),
                'portion_g' => (float) $l->portion_g,
                'source' => $l->source,
                'nutrition_snapshot' => $l->nutrition_snapshot_json,
            ])->values(),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function destroy(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! Hash::check((string) $validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The provided password is incorrect.'],
            ]);
        }

        DB::transaction(function () use ($user, $auditLogger): void {
            $user->tokens()->delete();

            $user->status = 'deleted';
            $user->email = "deleted+{$user->id}@deleted.rezella.local";
            $user->save();

            if ($user->profile !== null) {
                $user->profile->display_name = 'Deleted User';
                $user->profile->birth_date = null;
                $user->profile->height_cm = null;
                $user->profile->save();
            }

            $auditLogger->record(
                actorUserId: $user->id,
                entityType: 'user',
                entityId: $user->id,
                action: 'account.deletion_initiated',
            );
        });

        return response()->json([
            'status' => 'deletion_initiated',
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }
}
