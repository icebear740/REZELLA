<?php

namespace App\Domain\AI\Actions;

use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Services\AIQuotaService;
use App\Domain\AI\Services\BudgetGuard;
use App\Domain\AI\Services\CoachSafetyGuard;
use App\Domain\Entitlements\Services\EntitlementService;
use App\Models\AiConversation;
use App\Models\AiRequest;
use App\Models\AiUsageQuota;
use App\Models\AiUsageRecord;
use App\Models\Assessment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendCoachRequestAction
{
    public function __construct(
        private readonly EntitlementService $entitlements,
        private readonly AIQuotaService $quotaService,
        private readonly BudgetGuard $budgetGuard,
        private readonly CoachSafetyGuard $safetyGuard,
        private readonly AIProviderInterface $provider,
    ) {}

    /**
     * Execute a billable AI Coach request with atomic InnoDB quota reservation,
     * idempotency deduplication, provider call outside DB transaction, and refund on failure.
     *
     * @return array{http_status: int, payload: array<string, mixed>}
     */
    public function execute(
        User $user,
        string $idempotencyKey,
        string $message,
        ?string $conversationId,
        string $requestId,
    ): array {
        $featureKey = 'ai_coach';
        $window = $this->quotaService->currentDailyWindow();
        $limit = $this->entitlements->dailyCoachLimit($user);

        // 1. Deterministic safety check (does not consume paid provider call if blocked up-front? Still respects idempotency; if blocked, return safe refusal without charging!)
        $safety = $this->safetyGuard->inspectUserMessage($message);
        if ($safety['blocked']) {
            $usage = $this->quotaService->getUsageSummary($user, $featureKey);

            return [
                'http_status' => 200,
                'payload' => [
                    'request_id' => $requestId,
                    'conversation_id' => $conversationId,
                    'answer' => $safety['safe_reply'],
                    'usage' => $usage,
                    'remaining' => $usage['remaining'],
                    'billable' => false,
                ],
            ];
        }

        // 2. Check organization daily spend budget before reserving
        if (! $this->budgetGuard->hasRemainingDailyBudget()) {
            return [
                'http_status' => 503,
                'payload' => [
                    'code' => 'AI_BUDGET_UNAVAILABLE',
                    'message' => 'AI Coach is temporarily paused due to daily budget protection. Your planner and food log remain fully available.',
                    'details' => null,
                    'request_id' => $requestId,
                ],
            ];
        }

        // 3. Atomic InnoDB transaction: idempotency check + quota reservation
        $reservation = DB::transaction(function () use ($user, $idempotencyKey, $featureKey, $window, $limit): array {
            $existing = AiRequest::query()
                ->where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->status === 'completed') {
                    return ['state' => 'replay', 'ai_request' => $existing];
                }
                if ($existing->status === 'reserved') {
                    return ['state' => 'in_progress'];
                }
            }

            // Ensure quota row exists for this user + period, then lock it
            AiUsageQuota::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'feature_key' => $featureKey,
                    'period_start' => $window['period_start_utc'],
                ],
                [
                    'period_end' => $window['period_end_utc'],
                    'reserved_count' => 0,
                    'consumed_count' => 0,
                ],
            );

            $quota = AiUsageQuota::query()
                ->where('user_id', $user->id)
                ->where('feature_key', $featureKey)
                ->where('period_start', $window['period_start_utc'])
                ->lockForUpdate()
                ->firstOrFail();

            if (($quota->consumed_count + $quota->reserved_count) >= $limit) {
                return ['state' => 'exhausted'];
            }

            $quota->reserved_count = $quota->reserved_count + 1;
            $quota->save();

            $aiRequest = AiRequest::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'idempotency_key' => $idempotencyKey,
                ],
                [
                    'feature_key' => $featureKey,
                    'status' => 'reserved',
                    'provider' => (string) config('ai.provider', 'mock'),
                    'model' => (string) config('ai.model', 'rezella-safe-mock-v1'),
                    'started_at' => now()->utc(),
                ],
            );

            return [
                'state' => 'reserved',
                'ai_request' => $aiRequest,
                'quota_id' => $quota->id,
            ];
        });

        if ($reservation['state'] === 'replay') {
            /** @var AiRequest $existingReq */
            $existingReq = $reservation['ai_request'];
            $usage = $this->quotaService->getUsageSummary($user, $featureKey);

            return [
                'http_status' => 200,
                'payload' => [
                    'request_id' => $requestId,
                    'conversation_id' => $conversationId,
                    'answer' => $existingReq->response_text,
                    'usage' => $usage,
                    'remaining' => $usage['remaining'],
                    'idempotent_replay' => true,
                ],
            ];
        }

        if ($reservation['state'] === 'in_progress') {
            return [
                'http_status' => 409,
                'payload' => [
                    'code' => 'REQUEST_IN_PROGRESS',
                    'message' => 'A request with this Idempotency-Key is already being processed.',
                    'details' => null,
                    'request_id' => $requestId,
                ],
            ];
        }

        if ($reservation['state'] === 'exhausted') {
            $usage = $this->quotaService->getUsageSummary($user, $featureKey);

            return [
                'http_status' => 429,
                'payload' => [
                    'code' => 'AI_QUOTA_EXHAUSTED',
                    'message' => 'You have used your daily AI Coach quota. Your planner and food log remain available.',
                    'details' => [
                        'limit' => $usage['limit'],
                        'remaining' => 0,
                        'reset_at' => $usage['reset_at'],
                    ],
                    'request_id' => $requestId,
                ],
            ];
        }

        /** @var AiRequest $aiRequest */
        $aiRequest = $reservation['ai_request'];
        $quotaId = (string) $reservation['quota_id'];

        // 4. Build minimal sanitized context (no PII: no email, name, tokens) and call provider OUTSIDE DB transaction
        $latestAssessment = Assessment::query()
            ->where('user_id', $user->id)
            ->where('status', 'confirmed')
            ->latest('version')
            ->first();

        $sanitizedContext = [
            'goal_type' => $latestAssessment?->snapshot_json['goal_type'] ?? null,
            'allergen_codes' => $latestAssessment?->snapshot_json['allergen_codes'] ?? [],
            'dietary_rules' => $latestAssessment?->snapshot_json['dietary_rules'] ?? [],
        ];

        try {
            $result = $this->provider->generate($message, $sanitizedContext);
        } catch (Throwable) {
            // Release reservation on provider failure so user is not charged
            DB::transaction(function () use ($quotaId, $aiRequest): void {
                $quota = AiUsageQuota::query()->whereKey($quotaId)->lockForUpdate()->first();
                if ($quota !== null && $quota->reserved_count > 0) {
                    $quota->reserved_count = $quota->reserved_count - 1;
                    $quota->save();
                }

                $aiRequest->status = 'refunded';
                $aiRequest->completed_at = now()->utc();
                $aiRequest->save();
            });

            return [
                'http_status' => 503,
                'payload' => [
                    'code' => 'AI_PROVIDER_UNAVAILABLE',
                    'message' => 'AI Coach is temporarily unavailable. Your quota was not consumed.',
                    'details' => null,
                    'request_id' => $requestId,
                ],
            ];
        }

        // 5. Commit settlement & conversation record transactionally
        $conversation = DB::transaction(function () use ($user, $quotaId, $aiRequest, $result, $conversationId, $message): AiConversation {
            $quota = AiUsageQuota::query()->whereKey($quotaId)->lockForUpdate()->firstOrFail();
            if ($quota->reserved_count > 0) {
                $quota->reserved_count = $quota->reserved_count - 1;
            }
            $quota->consumed_count = $quota->consumed_count + 1;
            $quota->save();

            $nowUtc = now()->utc();
            $aiRequest->status = 'completed';
            $aiRequest->provider = $result['provider'];
            $aiRequest->model = $result['model'];
            $aiRequest->input_tokens = $result['input_tokens'];
            $aiRequest->output_tokens = $result['output_tokens'];
            $aiRequest->estimated_cost_usd = (string) $result['estimated_cost_usd'];
            $aiRequest->response_text = $result['answer'];
            $aiRequest->completed_at = $nowUtc;
            $aiRequest->save();

            AiUsageRecord::query()->create([
                'ai_request_id' => $aiRequest->id,
                'user_id' => $user->id,
                'units' => 1,
                'cost_usd' => (string) $result['estimated_cost_usd'],
                'occurred_at' => $nowUtc,
            ]);

            $conv = $conversationId !== null
                ? AiConversation::query()->where('id', $conversationId)->where('user_id', $user->id)->first()
                : null;

            if ($conv === null) {
                $conv = AiConversation::query()->create([
                    'user_id' => $user->id,
                    'context_type' => 'general_coach',
                ]);
            }

            $conv->messages()->create([
                'role' => 'user',
                'redacted_content' => mb_substr(trim($message), 0, 500),
            ]);
            $conv->messages()->create([
                'role' => 'assistant',
                'redacted_content' => $result['answer'],
            ]);

            return $conv;
        });

        $usage = $this->quotaService->getUsageSummary($user, $featureKey);

        return [
            'http_status' => 200,
            'payload' => [
                'request_id' => $requestId,
                'conversation_id' => $conversation->id,
                'answer' => $result['answer'],
                'usage' => $usage,
                'remaining' => $usage['remaining'],
            ],
        ];
    }
}
