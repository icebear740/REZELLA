# ANALYTICS AND SUCCESS METRICS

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

## Events
`signup_completed`, `assessment_started`, `assessment_confirmed`, `plan_draft_generated`, `plan_approved`, `meal_logged`, `planned_actual_viewed`, `adaptation_proposed`, `adaptation_applied`, `ai_request_completed`, `ai_quota_exhausted`, `weekly_return`, `plus_preview_viewed`.
## Metrics
Time-to-first-approved-plan, week-1 logging retention, 4-week active users, percentage of approved plans with safe substitutions, plan-fit survey, false-positive safety blocks, nutrition coverage, AI cost/active user, crash-free sessions and paid conversion after Plus launch.
## Privacy
Use event IDs and coarse properties; no free-text health notes or identifiable meal history in third-party analytics by default.
