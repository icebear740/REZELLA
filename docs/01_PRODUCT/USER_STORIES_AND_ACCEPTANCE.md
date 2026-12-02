# USER STORIES AND ACCEPTANCE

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

## Stories
- As a new user I can register without completing assessment; when I tap Create Plan, I see missing requirements.
- As a user with an allergy I never receive an automatically approved meal with unknown or conflicting allergen data.
- As a user I review a seven-day proposal before activation and see the reasoning and nutritional sources.
- As a user I log mie ayam instead of planned chicken rice and see both values preserved.
- As a user I can reject a suggested substitution without altering the current plan.
- As a Free user I retain food logging after AI credits are exhausted.
- As a returning user I can resume without streak penalties.
## Acceptance template
Given [state], when [action], then [observable result]; cover success, validation, permissions, conflict, quota, offline and provider failure for each story.
