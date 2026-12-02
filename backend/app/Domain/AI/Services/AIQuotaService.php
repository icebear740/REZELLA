<?php

namespace App\Domain\AI\Services;

use App\Domain\Entitlements\Services\EntitlementService;
use App\Models\AiUsageQuota;
use App\Models\User;
use Carbon\CarbonImmutable;

class AIQuotaService
{
    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    /**
     * Compute the current calendar-day quota window in the configured timezone,
     * returning UTC start/end timestamps for MySQL storage plus ISO reset_at.
     *
     * @return array{period_start_utc: CarbonImmutable, period_end_utc: CarbonImmutable, reset_at_iso: string}
     */
    public function currentDailyWindow(): array
    {
        $tz = (string) config('ai.quota_timezone', 'Asia/Jakarta');
        $localStart = CarbonImmutable::now($tz)->startOfDay();
        $localNext = $localStart->addDay();

        return [
            'period_start_utc' => $localStart->utc(),
            'period_end_utc' => $localNext->subSecond()->utc(),
            'reset_at_iso' => $localNext->toIso8601String(),
        ];
    }

    /**
     * @return array{feature: string, plan: string, used: int, limit: int, remaining: int, reset_at: string}
     */
    public function getUsageSummary(User $user, string $featureKey = 'ai_coach'): array
    {
        $resolved = $this->entitlements->resolveForUser($user);
        $limit = (int) ($resolved['quotas'][$featureKey.'_daily'] ?? 5);
        $window = $this->currentDailyWindow();

        $quota = AiUsageQuota::query()
            ->where('user_id', $user->id)
            ->where('feature_key', $featureKey)
            ->where('period_start', $window['period_start_utc'])
            ->first();

        $used = $quota !== null ? (int) ($quota->consumed_count + $quota->reserved_count) : 0;

        return [
            'feature' => $featureKey,
            'plan' => $resolved['plan'],
            'used' => $used,
            'limit' => $limit,
            'remaining' => max(0, $limit - $used),
            'reset_at' => $window['reset_at_iso'],
        ];
    }
}
