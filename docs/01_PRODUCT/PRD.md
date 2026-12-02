# PRD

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

## Executive summary
REZELLA is an AI-assisted nutrition and lifestyle product delivered first through a public website and authenticated responsive web application. A native mobile application follows after the web product is stable. Both clients share validated nutrition data, deterministic rules, contextual coaching, one Laravel API and one MySQL database. Release strategy: functional Free MVP followed by deeper Plus intelligence.
## Personas
1. Busy worker with unpredictable schedule and limited cooking time. 2. Student with tight food budget. 3. Fitness-focused user seeking adequate nutrition. 4. User with dietary restrictions who requires transparent, conservative filtering.
## Core journeys and requirements
### R1 Account & assessment — P0
Register/login, editable profile, goal, height, weight, activity, routine, budget, dietary preferences, allergies and relevant constraints. Signup may be completed without assessment; planner generation requires confirmed assessment summary. Save snapshot/version and user consent.
**Acceptance:** incomplete required fields block plan creation with actionable guidance; user can edit; no accidental disclosure across accounts.
### R2 Nutrition catalog — P0
Search vetted foods and serving sizes; preserve source, licensing, revision, units and uncertainty. Unknown values must be labeled unknown. Ingredient/allergen completeness is tracked.
**Acceptance:** food with unverified allergen metadata cannot be auto-certified safe.
### R3 Seven-day planner — P0
Generate candidate meals against calorie/macronutrient targets, restrictions, budget, availability and prep time. Preview and explain, require approval, activate and retain versions. Show daily/weekly history.
**Acceptance:** unsafe candidate rejected; no historical overwrite; rejected preview not activated.
### R4 Food log and planned-vs-actual — P0
Log planned meal or different food, portions and time. Edit logs with audit history; display comparisons without judgment. Missing logs are not assumed to be skipped meals.
### R5 Basic adaptation — P0
Suggest verified meal substitutions, show differences and rationale, require user confirmation for changing approved plan; store adaptation event and new plan version.
### R6 Contextual AI Coach — P0
Explain meal choices and plan; answer bounded nutrition questions; show quota and gracefully fall back to non-AI features. Never diagnose or invent nutrition values.
### R7 Progress and reminders — P0
Weight trend, meal log summaries, nutrition totals, optional meal-time reminders; no guilt/streak reset.
### R8 Entitlements and usage — P0 foundation
Server-enforced feature permissions, per-user quota, provider cost tracking and plan types; actual billing not required for MVP.
## Nonfunctional requirements
Secure transport, least privilege, idempotent writes, accessible controls, usable offline/poor network states, retries without duplicate charges, observability with redaction, predictable response times and graceful provider outage handling.
## Out of scope MVP
Photo recognition, voice, wearables, full behavior modeling, advanced weekly/monthly AI reviews, complex life-context simulation, live payments and advanced family planning.
## Release acceptance
Complete first-plan flow; log an off-plan meal; see accurate comparison; safely substitute a meal; preserve history; block allergen violations; enforce quota; pass privacy/security and accessibility checks.
## Risks
Nutrition accuracy, ingredient incompleteness, LLM hallucination, food licensing, cost overruns, user overreliance, subscription policy and data sensitivity. Mitigate with source provenance, deterministic validation, human-reviewed rules and conservative disclaimers.

## Monetization decision update (v1.1)
Free users receive 5 successful billable AI Coach prompts/day. Plus proposes 50/day plus exclusive deeper coaching and behavior intelligence. Limits are backend-configured; payments and premium features follow the core MVP. See `../09_MONETIZATION/FREE_PLUS_AND_BILLING.md`.

## Platform delivery decision (v1.2)
The first release includes both a public marketing/landing website and an authenticated responsive web application. Native React Native mobile development is deferred until the web release gate passes and is explicitly approved. Web and future mobile share the same backend, database, account system, API contracts, AI Gateway and entitlements. See `../03_ARCHITECTURE/WEB_ARCHITECTURE.md` and `../03_ARCHITECTURE/SYSTEM_ARCHITECTURE.md`.
