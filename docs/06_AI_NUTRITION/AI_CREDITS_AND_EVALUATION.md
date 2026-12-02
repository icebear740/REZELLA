# AI Quota, Cost Ledger & Evaluation — v1.1

## Locked product policy
- Free: **5 user-initiated AI Coach prompts per user per day**.
- Plus: **proposed 50 prompts per user per day** (not final; validate unit economics before launch).
- Plus additionally unlocks premium experiences (root-cause coaching, deeper behavior insights, advanced adaptation, weekly/monthly AI reviews, etc.), staged post-MVP.
- Quotas count **successful billable user-initiated AI Coach interactions**, not all nutrition operations. Non-chat AI generation/reviews have separate internal budgets and usage tracking.
- A prompt is a user-initiated request that actually invokes a paid LLM. Deterministic rule-only actions do not consume prompt quota.
- Provider invoices the REZELLA business based on usage, generally input/output tokens, **not a flat per-prompt fee**. One user prompt can trigger multiple vendor calls; prevent uncontrolled fan-out.
- Model is **provider-configurable**; no specific model, price, or free-tier entitlement is guaranteed until official documentation and account billing are verified.

## Server-side enforcement
1. Authenticate user and verify ownership and account status.
2. Resolve entitlement from server-side plan/subscription state; never trust client plan flags.
3. Rate-limit IP, device and user separately from product quotas.
4. Determine intent and whether a provider call is necessary.
5. Enforce per-request input/output token caps and feature-level cost ceilings.
6. Atomically reserve one quota unit in a transaction with unique request idempotency key; reject if quota exhausted.
7. Invoke configured provider server-side, using minimal permitted context.
8. Validate schema, safety, and output. Record provider token usage and estimated cost.
9. Commit usage on successful billable completion; release reservation on eligible failure/timeouts; reconcile uncertain provider outcomes without double-charging.
10. Return remaining quota and reset time (defined using account timezone policy; MVP proposal: Asia/Jakarta calendar day).

## Financial guardrails
- Set daily and monthly organization spend limits, per-feature caps, max context length, max output tokens, timeouts, and provider concurrency limits.
- Alert at 50%, 80%, 100% of internal budget; apply graceful fallback/queue/reject on hard caps.
- Track cost per active user, free-user subsidy, Plus contribution margin, p50/p95 request cost, provider failure rate.
- Include automatic planner generation, review jobs, retries, image analysis and background AI calls in total cost—not only chat.
- Subscription gross revenue is not net profit: include app-store fees, payment costs, taxes, infra, support and refunds.
- Do not expose provider API keys in React Native; secrets live only on server.

## Data model
- `subscription_plans(id, code, status, price_amount, currency, billing_period)`
- `plan_entitlements(id, plan_id, feature_key, quota_limit, quota_period, enabled)`
- `subscriptions(id, user_id, plan_id, provider, provider_subscription_id, status, current_period_start, current_period_end)`
- `ai_usage_quotas(id, user_id, feature_key, period_start, period_end, reserved_count, consumed_count)` unique `(user_id,feature_key,period_start)`
- `ai_requests(id, user_id, idempotency_key, feature_key, status, provider, model, input_tokens, output_tokens, estimated_cost_usd, started_at, completed_at)` unique `(user_id,idempotency_key)`
- `ai_usage_records(id, ai_request_id, user_id, units, cost_usd, occurred_at)`
- `payment_transactions(id, user_id, subscription_id, provider_event_id, amount, currency, status, occurred_at)` unique provider event.
Use migrations, constraints and transactions; record no raw sensitive prompts in usage ledger.

## API contract
- `GET /api/v1/ai/usage`: `{feature:"ai_coach", used:2, limit:5, remaining:3, reset_at:"..."}`.
- `POST /api/v1/ai/chat`: requires idempotency key; returns response, quota and safe error codes `AI_QUOTA_EXHAUSTED`, `AI_BUDGET_UNAVAILABLE`, `AI_PROVIDER_UNAVAILABLE`.
- `GET /api/v1/entitlements`: enabled feature keys, quotas, plan.
- `GET /api/v1/subscription`: current status; billing endpoints remain behind feature flags until provider selected.

## Test acceptance
- Free 5th prompt succeeds; 6th returns quota exhausted; Plus proposed 50th succeeds, 51st rejected.
- 20 concurrent requests cannot overspend quota; retries with same idempotency key do not double-charge.
- Failed AI provider calls release eligible reservations; uncertain outcomes reconcile.
- One user's quota never changes another user's balance.
- Free and Plus can still use deterministic planner/logging after prompt quota exhaustion.
- Global budget cap prevents new billable requests while preserving core non-AI functions.
- Subscription downgrade/expiry and forged mobile plan flag cannot bypass entitlements.

## Evaluation
Track safety pass rate, allergy-rule violations (target zero), grounding to verified food data, schema adherence, p95 latency, task completion, and unit economics. Prices and model capabilities must be checked against official vendor docs at procurement time.
