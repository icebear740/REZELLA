# DOMAIN AND STATE MACHINES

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

## Bounded domains
Identity/Profile; Assessment; Nutrition Catalog; Planning; Food Logging; Progress; AI Coaching; Entitlements; Notifications; Billing (future).
## State machines
Assessment: NOT_STARTED → IN_PROGRESS → COMPLETED → CONFIRMED → OUTDATED.
Plan: DRAFT → APPROVED → ACTIVE → COMPLETED/ARCHIVED; adjustments create a new version, older versions remain readable.
Adaptation: PROPOSED → VALIDATED → AWAITING_APPROVAL → APPLIED or REJECTED/EXPIRED.
AI insight: GENERATED → PRESENTED → ACKNOWLEDGED → APPLIED/DISMISSED.
Subscription: FREE/ACTIVE/PAST_DUE/CANCELED/EXPIRED (provider-verified).
## Invariants
One active plan per user per overlapping effective window (enforce in application and transaction); logs reference user and optionally plan item; never assume unlogged = not eaten; source and unit metadata mandatory for nutrition facts.
