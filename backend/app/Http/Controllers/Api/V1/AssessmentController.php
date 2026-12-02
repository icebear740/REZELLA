<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Assessment\Actions\ConfirmAssessmentAction;
use App\Domain\Assessment\Actions\CreateAssessmentDraftAction;
use App\Domain\Assessment\Actions\UpdateAssessmentAnswersAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ConfirmAssessmentRequest;
use App\Http\Requests\Api\V1\UpdateAssessmentRequest;
use App\Http\Resources\Api\V1\AssessmentResource;
use App\Models\Assessment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssessmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $assessments = Assessment::query()
            ->where('user_id', $user->id)
            ->with('answers')
            ->orderByDesc('version')
            ->get();

        $hasConfirmed = $assessments->contains(fn (Assessment $a): bool => $a->status === 'confirmed');

        return response()->json([
            'assessments' => AssessmentResource::collection($assessments)->resolve($request),
            'has_confirmed_assessment' => $hasConfirmed,
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function store(Request $request, CreateAssessmentDraftAction $createDraft): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assessment = $createDraft->execute($user);

        return response()->json([
            'assessment' => (new AssessmentResource($assessment))->resolve($request),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ], 201);
    }

    public function update(
        UpdateAssessmentRequest $request,
        Assessment $assessment,
        UpdateAssessmentAnswersAction $updateAnswers,
    ): JsonResponse {
        Gate::authorize('update', $assessment);

        $updated = $updateAnswers->execute($assessment, $request->validated('answers'));

        return response()->json([
            'assessment' => (new AssessmentResource($updated))->resolve($request),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function confirm(
        ConfirmAssessmentRequest $request,
        Assessment $assessment,
        ConfirmAssessmentAction $confirmAssessment,
    ): JsonResponse {
        Gate::authorize('confirm', $assessment);

        /** @var User $user */
        $user = $request->user()->load('profile');

        $confirmed = $confirmAssessment->execute(
            user: $user,
            assessment: $assessment,
            consentAccepted: (bool) $request->validated('consent_accepted'),
        );

        return response()->json([
            'assessment' => (new AssessmentResource($confirmed))->resolve($request),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }
}
