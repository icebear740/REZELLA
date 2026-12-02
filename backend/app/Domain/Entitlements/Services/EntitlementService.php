<?php

namespace App\Domain\Entitlements\Services;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;

class EntitlementService
{
    /**
     * Resolve authoritative server-side plan and entitlements for a user.
     * Never trusts client-supplied plan flags.
     *
     * @return array{plan: string, features: array<string, bool>, quotas: array<string, int>}
     */
    public function resolveForUser(User $user): array
    {
        $nowUtc = now()->utc();

        $activeSub = Subscription::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('current_period_start', '<=', $nowUtc)
            ->where('current_period_end', '>=', $nowUtc)
            ->with('plan.entitlements')
            ->latest('current_period_end')
            ->first();

        $plan = $activeSub?->plan;

        if ($plan === null) {
            $plan = SubscriptionPlan::query()
                ->where('code', 'free')
                ->with('entitlements')
                ->first();
        }

        if ($plan === null) {
            return [
                'plan' => 'free',
                'features' => [
                    'ai_coach' => true,
                    'root_cause_coaching' => false,
                    'weekly_ai_review' => false,
                ],
                'quotas' => [
                    'ai_coach_daily' => 5,
                ],
            ];
        }

        $features = [];
        $quotas = [];

        foreach ($plan->entitlements as $ent) {
            $features[$ent->feature_key] = (bool) $ent->enabled;
            if ($ent->quota_limit !== null) {
                $suffix = $ent->quota_period ? '_'.$ent->quota_period : '';
                $quotas[$ent->feature_key.$suffix] = (int) $ent->quota_limit;
            }
        }

        return [
            'plan' => $plan->code,
            'features' => $features,
            'quotas' => $quotas,
        ];
    }

    public function dailyCoachLimit(User $user): int
    {
        $resolved = $this->resolveForUser($user);

        return (int) ($resolved['quotas']['ai_coach_daily'] ?? 5);
    }
}
