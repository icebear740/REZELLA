<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FoodLog;
use App\Models\Measurement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $since = CarbonImmutable::now('UTC')->subDays(6)->startOfDay();

        $recentLogs = FoodLog::query()
            ->where('user_id', $user->id)
            ->where('status', 'logged')
            ->where('eaten_at', '>=', $since)
            ->get();

        $daysWithLogs = $recentLogs
            ->map(fn (FoodLog $l): string => $l->eaten_at->utc()->toDateString())
            ->unique()
            ->count();

        $totalKcal = round((float) $recentLogs->sum(fn ($l) => (float) ($l->nutrition_snapshot_json['kcal'] ?? 0)), 2);
        $totalProtein = round((float) $recentLogs->sum(fn ($l) => (float) ($l->nutrition_snapshot_json['protein_g'] ?? 0)), 2);
        $totalFiber = round((float) $recentLogs->sum(fn ($l) => (float) ($l->nutrition_snapshot_json['fiber_g'] ?? 0)), 2);

        $measurements = Measurement::query()
            ->where('user_id', $user->id)
            ->orderByDesc('measured_at')
            ->limit(14)
            ->get();

        $latestWeight = $measurements->first()?->weight_kg;
        $oldestWeight = $measurements->last()?->weight_kg;
        $weightDelta = ($latestWeight !== null && $oldestWeight !== null && $measurements->count() > 1)
            ? round((float) $latestWeight - (float) $oldestWeight, 2)
            : null;

        return response()->json([
            'window_days' => 7,
            'days_logged' => $daysWithLogs,
            'total_logs' => $recentLogs->count(),
            'averages_on_logged_days' => [
                'kcal' => $daysWithLogs > 0 ? round($totalKcal / $daysWithLogs, 1) : 0,
                'protein_g' => $daysWithLogs > 0 ? round($totalProtein / $daysWithLogs, 1) : 0,
                'fiber_g' => $daysWithLogs > 0 ? round($totalFiber / $daysWithLogs, 1) : 0,
            ],
            'weight_trend' => [
                'latest_kg' => $latestWeight !== null ? (float) $latestWeight : null,
                'delta_kg' => $weightDelta,
                'measurements' => $measurements->map(fn (Measurement $m): array => [
                    'id' => $m->id,
                    'weight_kg' => (float) $m->weight_kg,
                    'measured_at' => $m->measured_at->utc()->toIso8601String(),
                ])->values(),
            ],
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function storeMeasurement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'weight_kg' => ['required', 'numeric', 'min:25', 'max:350'],
            'measured_at' => ['sometimes', 'date'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $measurement = $user->measurements()->create([
            'weight_kg' => (string) $validated['weight_kg'],
            'measured_at' => isset($validated['measured_at'])
                ? CarbonImmutable::parse((string) $validated['measured_at'])->utc()
                : now()->utc(),
        ]);

        return response()->json([
            'measurement' => [
                'id' => $measurement->id,
                'weight_kg' => (float) $measurement->weight_kg,
                'measured_at' => $measurement->measured_at->utc()->toIso8601String(),
            ],
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ], 201);
    }
}
