# TEST CASE MATRIX

> Status: REZELLA blueprint v1.0 (2026-10-16). This is a build specification, not a claim that the product is implemented.
> Decision labels: **LOCKED** = product direction approved; **PROPOSED** = implementation choice awaiting validation; **FUTURE** = outside MVP.

## Product invariants
- REZELLA is an adaptive nutrition and lifestyle coach for Gen Z; tagline: **Health that fits your life**.
- Core loop: Understand → Plan → Live → Log → Learn → Adapt.
- Never punish deviations or inactivity; planned meals and actual logs are separate immutable historical concepts.
- Assessments can be skipped at registration but are required before generating a planner.
- Allergies and restrictions are hard constraints; missing or uncertain ingredient/allergen data must block automatic safety assertions.
- LLMs propose/explain, deterministic services validate, and important changes require explicit user approval.
- Free is useful; Plus provides deeper personalization, automation and insights, not only more prompts.

| ID | Scenario | Expected |
|---|---|---|
| T01 | Register, skip assessment | Home available, planner gated |
| T02 | Confirm complete assessment | Snapshot immutable and usable |
| T03 | Peanut allergy, peanut ingredient | Candidate rejected |
| T04 | Unknown allergen status | Not labeled safe |
| T05 | Approve draft plan | One active version, history retained |
| T06 | Log different meal | Planned and actual both visible |
| T07 | Reject substitution | Active plan unchanged |
| T08 | Approve substitution | New version with audit event |
| T09 | Exhaust AI quota | Coach gated, basic logging works |
| T10 | Retry same request key | No duplicate charge/log |
| T11 | Cross-user resource ID | 403/404 without disclosure |
| T12 | Return after 4 days | No punishment/reassessment forced |
| T13 | Provider unavailable | Safe fallback, no fabricated nutrition |
| T14 | Offline draft sync | No duplicates, conflicts surfaced |

## AI quota regression (v1.1)
Test 5/6 Free requests, 50/51 Plus requests, concurrent requests, idempotency retry, provider failure refund, plan expiry, forged subscription flags, global budget exhaustion and cross-user isolation.
