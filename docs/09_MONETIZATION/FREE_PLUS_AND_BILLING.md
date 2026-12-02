# Free / Plus & Billing — v1.1

## Product decision
Free is a useful meal planning and food logging app with **5 user-initiated AI Coach prompts/day**. Plus includes **proposed 50 prompts/day**, plus differentiated premium capabilities. Quota figures are configurable backend entitlements, not client constants.

| Capability | Free | Plus (proposed) | Release |
|---|---|---|---|
| Assessment, profile, goals | Yes | Yes | MVP |
| Basic meal planner, food logging, planned vs actual | Yes | Yes | MVP |
| Rule-based food alternatives and safety validation | Yes | Yes | MVP |
| AI Coach prompts | 5/day | 50/day | MVP, Plus in beta |
| Basic progress and meal reminders | Yes | Yes | MVP |
| Root-cause coaching and friction insights | No | Yes | Post-MVP |
| Life Context advanced planning | No | Yes | Post-MVP |
| Weekly/monthly AI reviews | No | Yes | Post-MVP |
| Plan Confidence and adaptive difficulty | No | Yes | Post-MVP |
| Photo-based food analysis | No | Candidate | Future |

## Pricing and economics
Subscription price, billing provider, payment terms, renewal and refund rules remain **OPEN**. Do not promise unlimited AI. Calculate gross margin using actual provider token usage, infrastructure, app-store/payment fees, taxes and support. Free users generate subsidy cost; model adoption and quota utilization at multiple scales.

## Subscription security
Entitlements enforced on Laravel server; billing webhooks verified, replay-protected and idempotent. Do not grant Plus solely because the app reports a successful purchase. Grace periods, restore purchases, cancellation and expiry must be explicit and tested. Platform billing requirements must be reviewed for each app store before shipping.

## Upgrade UX
Show useful Plus feature preview and transparent quotas, not an aggressive prompt-only paywall. At quota exhaustion keep free non-AI features usable; display remaining allowance/reset time and optional upgrade. No health-safety information should be withheld behind a paywall.

See `../06_AI_NUTRITION/AI_CREDITS_AND_EVALUATION.md` for request lifecycle and accounting.
