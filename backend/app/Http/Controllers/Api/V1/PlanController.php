<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Planning\Actions\ApproveAdaptationAction;
use App\Domain\Planning\Actions\ApprovePlanVersionAction;
use App\Domain\Planning\Actions\GeneratePlanDraftAction;
use App\Domain\Planning\Actions\ProposeMealSubstitutionAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PlanVersionResource;
use App\Models\AdaptationAction;
use App\Models\MealPlan;
use App\Models\PlanVersion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PlanController extends Controller
{
    public function generate(Request $request, GeneratePlanDraftAction $generateDraft): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['sometimes', 'date'],
            'days' => ['sometimes', 'integer', 'min:1', 'max:7'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $version = $generateDraft->execute(
            user: $user,
            startDate: $validated['start_date'] ?? null,
            days: isset($validated['days']) ? (int) $validated['days'] : 7,
        );

        return response()->json([
            'plan_version' => (new PlanVersionResource($version))->resolve($request),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ], 201);
    }

    public function current(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $mealPlan = MealPlan::query()
            ->where('user_id', $user->id)
            ->with(['activeVersion.plannedMeals.food'])
            ->latest('created_at')
            ->first();

        $latestDraft = null;
        if ($mealPlan !== null) {
            $latestDraft = PlanVersion::query()
                ->where('meal_plan_id', $mealPlan->id)
                ->where('status', 'draft')
                ->with('plannedMeals.food')
                ->orderByDesc('version_number')
                ->first();
        }

        return response()->json([
            'meal_plan_id' => $mealPlan?->id,
            'active_version' => $mealPlan?->activeVersion
                ? (new PlanVersionResource($mealPlan->activeVersion))->resolve($request)
                : null,
            'draft_version' => $latestDraft
                ? (new PlanVersionResource($latestDraft))->resolve($request)
                : null,
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $versions = PlanVersion::query()
            ->whereHas('mealPlan', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('created_at')
            ->orderByDesc('version_number')
            ->limit(25)
            ->get();

        return response()->json([
            'versions' => PlanVersionResource::collection($versions)->resolve($request),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function approveVersion(
        Request $request,
        MealPlan $mealPlan,
        int $version,
        ApprovePlanVersionAction $approveVersion,
    ): JsonResponse {
        Gate::authorize('approve', $mealPlan);

        /** @var User $user */
        $user = $request->user();
        $approved = $approveVersion->execute($user, $mealPlan, $version);

        return response()->json([
            'plan_version' => (new PlanVersionResource($approved))->resolve($request),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function proposeAdaptation(
        Request $request,
        MealPlan $mealPlan,
        ProposeMealSubstitutionAction $proposeSubstitution,
    ): JsonResponse {
        Gate::authorize('adapt', $mealPlan);

        $validated = $request->validate([
            'planned_meal_id' => ['required', 'uuid'],
            'replacement_food_id' => ['required', 'uuid'],
            'portion_g' => ['sometimes', 'nullable', 'numeric', 'min:10', 'max:2000'],
            'reason_code' => ['sometimes', 'string', 'max:64'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $mealPlan->load('activeVersion');

        $action = $proposeSubstitution->execute(
            user: $user,
            mealPlan: $mealPlan,
            plannedMealId: (string) $validated['planned_meal_id'],
            replacementFoodId: (string) $validated['replacement_food_id'],
            portionG: isset($validated['portion_g']) ? (float) $validated['portion_g'] : null,
            reasonCode: (string) ($validated['reason_code'] ?? 'user_preference_swap'),
        );

        return response()->json([
            'adaptation' => [
                'id' => $action->id,
                'status' => $action->status,
                'reason_code' => $action->reason_code,
                'proposal' => $action->proposal_json,
            ],
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ], 201);
    }

    public function approveAdaptation(
        Request $request,
        AdaptationAction $adaptation,
        ApproveAdaptationAction $approveAdaptation,
    ): JsonResponse {
        Gate::authorize('approve', $adaptation);

        /** @var User $user */
        $user = $request->user();
        $newVersion = $approveAdaptation->execute($user, $adaptation);

        return response()->json([
            'plan_version' => (new PlanVersionResource($newVersion))->resolve($request),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }
}
