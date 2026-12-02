<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Services\AuditLogger;
use App\Domain\Logging\Actions\LogFoodAction;
use App\Domain\Nutrition\Services\NutritionSnapshotBuilder;
use App\Http\Controllers\Controller;
use App\Models\FoodLog;
use App\Models\MealPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FoodLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $dateParam = is_string($request->query('date')) && trim($request->query('date')) !== ''
            ? CarbonImmutable::parse($request->query('date'))->toDateString()
            : CarbonImmutable::today()->toDateString();

        $dayStart = CarbonImmutable::parse($dateParam, 'UTC')->startOfDay();
        $dayEnd = $dayStart->endOfDay();

        $logs = FoodLog::query()
            ->where('user_id', $user->id)
            ->where('status', 'logged')
            ->whereBetween('eaten_at', [$dayStart, $dayEnd])
            ->orderBy('eaten_at')
            ->get();

        // Fetch planned meals for the same date from the active plan version (read-only)
        $activeMealPlan = MealPlan::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with(['activeVersion.plannedMeals' => fn ($q) => $q->whereDate('planned_for', $dateParam)->orderBy('meal_type')])
            ->latest('created_at')
            ->first();

        $plannedMeals = $activeMealPlan?->activeVersion?->plannedMeals ?? collect();

        $plannedTotals = [
            'kcal' => round((float) $plannedMeals->sum(fn ($m) => (float) ($m->nutrition_snapshot_json['kcal'] ?? 0)), 2),
            'protein_g' => round((float) $plannedMeals->sum(fn ($m) => (float) ($m->nutrition_snapshot_json['protein_g'] ?? 0)), 2),
            'carbs_g' => round((float) $plannedMeals->sum(fn ($m) => (float) ($m->nutrition_snapshot_json['carbs_g'] ?? 0)), 2),
            'fat_g' => round((float) $plannedMeals->sum(fn ($m) => (float) ($m->nutrition_snapshot_json['fat_g'] ?? 0)), 2),
            'fiber_g' => round((float) $plannedMeals->sum(fn ($m) => (float) ($m->nutrition_snapshot_json['fiber_g'] ?? 0)), 2),
        ];

        $actualTotals = [
            'kcal' => round((float) $logs->sum(fn ($l) => (float) ($l->nutrition_snapshot_json['kcal'] ?? 0)), 2),
            'protein_g' => round((float) $logs->sum(fn ($l) => (float) ($l->nutrition_snapshot_json['protein_g'] ?? 0)), 2),
            'carbs_g' => round((float) $logs->sum(fn ($l) => (float) ($l->nutrition_snapshot_json['carbs_g'] ?? 0)), 2),
            'fat_g' => round((float) $logs->sum(fn ($l) => (float) ($l->nutrition_snapshot_json['fat_g'] ?? 0)), 2),
            'fiber_g' => round((float) $logs->sum(fn ($l) => (float) ($l->nutrition_snapshot_json['fiber_g'] ?? 0)), 2),
        ];

        return response()->json([
            'date' => $dateParam,
            'logs' => $logs->map(fn (FoodLog $log): array => $this->serializeLog($log))->values(),
            'planned_meals' => $plannedMeals->map(fn ($m): array => [
                'id' => $m->id,
                'planned_for' => $m->planned_for->toDateString(),
                'meal_type' => $m->meal_type,
                'food_id' => $m->food_id,
                'portion_g' => (float) $m->portion_g,
                'nutrition_snapshot' => $m->nutrition_snapshot_json,
                'notes' => $m->notes,
            ])->values(),
            'comparison' => [
                'planned_totals' => $plannedTotals,
                'actual_totals' => $actualTotals,
                'note' => $logs->isEmpty()
                    ? 'No meals logged for this date yet. Unlogged days are never treated as missed meals.'
                    : 'Planned and actual entries are tracked separately to help your plan adapt to real life.',
            ],
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function store(Request $request, LogFoodAction $logFood): JsonResponse
    {
        $validated = $request->validate([
            'food_id' => ['sometimes', 'nullable', 'uuid', 'exists:foods,id'],
            'planned_meal_id' => ['sometimes', 'nullable', 'uuid'],
            'custom_name' => ['sometimes', 'nullable', 'string', 'max:180'],
            'portion_g' => ['required', 'numeric', 'min:1', 'max:5000'],
            'eaten_at' => ['sometimes', 'date'],
            'kcal' => ['sometimes', 'numeric', 'min:0', 'max:5000'],
            'protein_g' => ['sometimes', 'numeric', 'min:0', 'max:500'],
            'carbs_g' => ['sometimes', 'numeric', 'min:0', 'max:1000'],
            'fat_g' => ['sometimes', 'numeric', 'min:0', 'max:500'],
            'fiber_g' => ['sometimes', 'numeric', 'min:0', 'max:200'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $log = $logFood->execute($user, $validated);

        return response()->json([
            'food_log' => $this->serializeLog($log),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ], 201);
    }

    public function update(
        Request $request,
        FoodLog $foodLog,
        NutritionSnapshotBuilder $snapshotBuilder,
        AuditLogger $auditLogger,
    ): JsonResponse {
        Gate::authorize('update', $foodLog);

        $validated = $request->validate([
            'portion_g' => ['sometimes', 'numeric', 'min:1', 'max:5000'],
            'eaten_at' => ['sometimes', 'date'],
        ]);

        if (isset($validated['portion_g'])) {
            $newPortion = (float) $validated['portion_g'];
            $foodLog->portion_g = (string) $newPortion;

            if ($foodLog->food_id !== null) {
                $foodLog->load('food.source', 'food.foodNutrients.nutrient');
                if ($foodLog->food !== null) {
                    $foodLog->nutrition_snapshot_json = $snapshotBuilder->forPortion($foodLog->food, $newPortion);
                }
            } else {
                $snap = $foodLog->nutrition_snapshot_json;
                $snap['portion_g'] = round($newPortion, 2);
                $foodLog->nutrition_snapshot_json = $snap;
            }
        }

        if (isset($validated['eaten_at'])) {
            $foodLog->eaten_at = CarbonImmutable::parse((string) $validated['eaten_at'])->utc();
        }

        $foodLog->save();

        /** @var User $user */
        $user = $request->user();
        $auditLogger->record(
            actorUserId: $user->id,
            entityType: 'food_log',
            entityId: $foodLog->id,
            action: 'food_log.updated',
            safeMetadata: ['updated_fields' => implode(',', array_keys($validated))],
        );

        return response()->json([
            'food_log' => $this->serializeLog($foodLog->refresh()),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function destroy(Request $request, FoodLog $foodLog, AuditLogger $auditLogger): JsonResponse
    {
        Gate::authorize('delete', $foodLog);

        $foodLog->status = 'deleted';
        $foodLog->save();

        /** @var User $user */
        $user = $request->user();
        $auditLogger->record(
            actorUserId: $user->id,
            entityType: 'food_log',
            entityId: $foodLog->id,
            action: 'food_log.deleted',
        );

        return response()->json([
            'status' => 'deleted',
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLog(FoodLog $log): array
    {
        return [
            'id' => $log->id,
            'planned_meal_id' => $log->planned_meal_id,
            'food_id' => $log->food_id,
            'portion_g' => (float) $log->portion_g,
            'eaten_at' => $log->eaten_at->utc()->toIso8601String(),
            'source' => $log->source,
            'status' => $log->status,
            'nutrition_snapshot' => $log->nutrition_snapshot_json,
        ];
    }
}
