# MOBILE ARCHITECTURE

> Status: **FUTURE PHASE**. Mobile starts only after responsive web is stable/released and the user approves. This is a build specification, not a claim that the product is implemented.
> Decision labels: **LOCKED** = product direction approved; **PROPOSED** = implementation choice awaiting validation; **FUTURE** = outside MVP.

## Product invariants
- REZELLA is an adaptive nutrition and lifestyle coach for Gen Z; tagline: **Health that fits your life**.
- Core loop: Understand → Plan → Live → Log → Learn → Adapt.
- Never punish deviations or inactivity; planned meals and actual logs are separate immutable historical concepts.
- Assessments can be skipped at registration but are required before generating a planner.
- Allergies and restrictions are hard constraints; missing or uncertain ingredient/allergen data must block automatic safety assertions.
- LLMs propose/explain, deterministic services validate, and important changes require explicit user approval.
- Free is useful; Plus provides deeper personalization, automation and insights, not only more prompts.

## Proposed stack
React Native with Expo and TypeScript; navigation via Expo Router or React Navigation (choose one); TanStack Query for server state; small local state store; secure token storage; forms + schema validation; theme tokens; optional SQLite for offline drafts.
## Feature-first structure
```text
mobile/src/
  app-or-navigation/
  features/{auth,assessment,home,planner,food-log,progress,coach,subscription,profile}/
  components/ui/
  api/
  theme/
  hooks/
  utils/
  types/
```
## Rules
Never store provider API secrets in app; never compute authoritative subscription entitlements client-side. Server is source of truth for plans and nutrition. Use typed API contracts, accessible touch targets, localized dates/units and reliable empty/error states.
## Screens MVP
Welcome/auth, Home, assessment wizard and summary, plan generation/preview/approval, daily/weekly plan, meal detail/substitution, food search/log, comparison, basic progress, contextual coach, profile/settings, quota status.

## Free / Plus UI integration (v1.1)
Fetch `/api/v1/ai/usage` and `/api/v1/entitlements`; show quota and reset time, upgrade preview, graceful exhausted state. Never infer paid access from local UI state. Core planner/logging remains usable after AI quota exhaustion.

## Delivery gate (v1.2)
Do not scaffold or implement the mobile client during web-first milestones. When authorized, build it as a second client of the existing versioned Laravel REST API and MySQL-backed account/data model. Do not create a separate backend, duplicate business rules, or separate AI quota implementation.
