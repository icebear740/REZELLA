# SCREEN IMPLEMENTATION PLAN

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

## Build order
1. Theme, typography, buttons, cards, bottom tabs, safe areas.
2. Auth/session and route guards.
3. Assessment steps, validation, summary/confirm.
4. Planner generation loading, preview, approval, daily/weekly views.
5. Food search/portion/log and comparison.
6. Substitution approval and coach.
7. Progress, settings, reminders, quota and offline/error states.
## Each screen must document
Purpose, entry route, input/output, API calls, loading/empty/error/permission state, validation, accessibility, analytics event and acceptance test.
## Localization
Initial Indonesian copy with consistent supportive voice; allow English later. Store canonical units and format locally.
