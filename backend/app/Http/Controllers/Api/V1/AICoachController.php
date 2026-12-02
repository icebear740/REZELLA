<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\AI\Actions\SendCoachRequestAction;
use App\Domain\AI\Services\AIQuotaService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AICoachController extends Controller
{
    public function usage(Request $request, AIQuotaService $quotaService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            ...$quotaService->getUsageSummary($user, 'ai_coach'),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function chat(Request $request, SendCoachRequestAction $sendCoachRequest): JsonResponse
    {
        $idempotencyKey = $request->header('Idempotency-Key');
        $requestId = (string) $request->attributes->get('request_id', '');

        if (! is_string($idempotencyKey) || trim($idempotencyKey) === '' || strlen($idempotencyKey) > 128) {
            return response()->json([
                'code' => 'VALIDATION_ERROR',
                'message' => 'A valid Idempotency-Key header is required.',
                'details' => ['Idempotency-Key' => ['Provide a unique Idempotency-Key header per logical request.']],
                'request_id' => $requestId,
            ], 422);
        }

        $maxChars = (int) config('ai.max_input_chars', 1000);
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', "max:{$maxChars}"],
            'conversation_id' => ['sometimes', 'nullable', 'uuid'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $result = $sendCoachRequest->execute(
            user: $user,
            idempotencyKey: trim($idempotencyKey),
            message: (string) $validated['message'],
            conversationId: isset($validated['conversation_id']) && is_string($validated['conversation_id'])
                ? $validated['conversation_id']
                : null,
            requestId: $requestId,
        );

        return response()->json($result['payload'], $result['http_status']);
    }
}
