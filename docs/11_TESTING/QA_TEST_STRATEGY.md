# QA TEST STRATEGY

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

## Pyramid
Unit: calculations, allergen/rule filtering, quotas, state machines. Integration: MySQL (InnoDB) constraints, transactions, queues, AI adapter mock, nutrition imports. API: auth/ownership/idempotency/errors. Mobile: component, navigation, accessibility, offline reconciliation. E2E: signup → assessment → plan → approve → log → compare → adapt.
## Mandatory negative cases
Allergen in composite food; missing ingredient metadata; outdated assessment; concurrent plan approval; duplicate AI request; provider timeout; exhausted credits; malicious user accessing another user; offline duplicate food log; canceled subscription; account deletion.
## Quality gates
No critical security or safety failures; stable regression suite; traceable requirements; tested rollback; acceptable latency and crash-free beta target (set thresholds before beta).
