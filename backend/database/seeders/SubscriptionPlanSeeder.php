<?php

namespace Database\Seeders;

use App\Models\PlanEntitlement;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Idempotent plan & entitlement seed.
     * Locked: Free 5 successful billable AI Coach prompts/day.
     * Proposed & configurable: Plus 50 prompts/day + premium features.
     */
    public function run(): void
    {
        $free = SubscriptionPlan::query()->updateOrCreate(
            ['code' => 'free'],
            [
                'name' => 'REZELLA Free',
                'status' => 'active',
                'price_amount_minor' => 0,
                'currency' => 'IDR',
                'billing_period' => 'monthly',
            ],
        );

        $plus = SubscriptionPlan::query()->updateOrCreate(
            ['code' => 'plus'],
            [
                'name' => 'REZELLA Plus (Proposed)',
                'status' => 'active',
                'price_amount_minor' => 0,
                'currency' => 'IDR',
                'billing_period' => 'monthly',
            ],
        );

        $entitlements = [
            [$free->id, 'ai_coach', 5, 'daily', true],
            [$free->id, 'root_cause_coaching', null, null, false],
            [$free->id, 'weekly_ai_review', null, null, false],
            [$plus->id, 'ai_coach', 50, 'daily', true],
            [$plus->id, 'root_cause_coaching', null, null, true],
            [$plus->id, 'weekly_ai_review', null, null, true],
        ];

        foreach ($entitlements as [$planId, $featureKey, $limit, $period, $enabled]) {
            PlanEntitlement::query()->updateOrCreate(
                ['plan_id' => $planId, 'feature_key' => $featureKey],
                [
                    'quota_limit' => $limit,
                    'quota_period' => $period,
                    'enabled' => $enabled,
                ],
            );
        }
    }
}
