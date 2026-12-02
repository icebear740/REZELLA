# DECISIONS AND OPEN QUESTIONS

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

## Locked
Brand, core loop, 5 bottom tabs (Home/Plan/Log/Progress/You), contextual AI Coach, React Native direction, MySQL (8.0+ / 8.4 LTS, InnoDB) primary database direction, hybrid AI/rules, Free/Plus value distinction, planner version history, nonpunitive UX.
## Proposed
Expo + TypeScript, Laravel REST API, Sanctum token authentication, Redis queues/cache, object storage, structured JSON outputs, provider abstraction, local notifications for initial MVP. Verify versions and vendor terms at implementation time.
## Open decisions
Nutrition dataset licensing and Indonesia food coverage; exact LLM and pricing; calculation methodology and clinical review; billing platform and store policy; privacy retention/deletion periods; subscription pricing; hosting region; whether Plan Confidence is Plus-only; detailed eligibility for users with complex medical conditions.
## Change control
Record each decision with owner, date, alternatives, rationale, impact and migration plan. Never silently promote a proposal to locked status.

## Decision update 2026-10-16
**LOCKED:** Free AI Coach 5 successful billable prompts/day; Plus unlocks larger quota and exclusive intelligence. **PROPOSED:** Plus 50/day. **OPEN:** exact AI model/provider, subscription price, payment provider, quota timezone policy, vendor pricing, and launch-stage premium availability.

## Decision update — Primary Database
**LOCKED:** Primary database changed from PostgreSQL to **MySQL (8.0+ / 8.4 LTS, InnoDB, `utf8mb4`)** to align with the approved development environment and Laravel stack. All schema types (`JSON`, `DECIMAL`, `DATETIME` UTC, `CHAR(36)`/`BINARY(16)` UUID PKs), indexing, and security defense-in-depth controls follow MySQL semantics rather than PostgreSQL-specific features (`jsonb`, `numeric`, native RLS, deferrable FKs, partial unique indexes).

## Decision update — Milestone 0 Bootstrap
**LOCKED for implementation:** `npm` workspaces for `apps/web` and `packages/shared`; local MySQL 8.4 LTS via Laragon (without Docker in M0); **Ordered UUIDv7 (`CHAR(36)`)** primary keys for domain tables; `apps/web` stack initialized with React + TypeScript + Vite + Tailwind CSS + React Router + TanStack Query; Laravel 13 REST API in `backend/`.
