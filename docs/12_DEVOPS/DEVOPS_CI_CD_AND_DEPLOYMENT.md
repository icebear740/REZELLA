# DEVOPS CI CD AND DEPLOYMENT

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

## Environments
Local, staging, production with isolated databases, secrets and AI budgets. Never use real sensitive health data in staging.
## CI
Lint/format, typecheck, unit/integration/API tests, migrations dry-run, dependency/secret scans, mobile build validation, OpenAPI contract checks.
## CD
Staging auto deploy on merge; production requires approval, backup, health checks and rollback. Mobile release through store channels with phased rollout. Manage migrations with expand/contract strategy.
## Observability
Request IDs, traces, error rates, AI costs/latency, quota denials, rule rejections, queue lag, crashes; redact sensitive data.
## Backups
Encrypted scheduled MySQL backups (consistent InnoDB snapshots / binary-log PITR where supported); restore drills and documented recovery objectives; object storage lifecycle; alert on failure.
