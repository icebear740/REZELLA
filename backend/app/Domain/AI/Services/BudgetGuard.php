<?php

namespace App\Domain\AI\Services;

use App\Models\AiUsageRecord;
use Carbon\CarbonImmutable;

class BudgetGuard
{
    public function hasRemainingDailyBudget(): bool
    {
        $maxDailyCost = (float) config('ai.max_daily_cost_usd', 10.0);
        if ($maxDailyCost <= 0) {
            return false;
        }

        $todayStartUtc = CarbonImmutable::now('UTC')->startOfDay();
        $spentToday = (float) AiUsageRecord::query()
            ->where('occurred_at', '>=', $todayStartUtc)
            ->sum('cost_usd');

        return $spentToday < $maxDailyCost;
    }
}
