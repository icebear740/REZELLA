# DESIGN SYSTEM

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

## Brand tokens
Background `#F8F6F0`; surface `#FFFDF8`; primary `#526B58`; dark green `#30483A`; text `#252824`; secondary `#777A72`; soft green `#E6EDE5`; beige `#EFE9DD`. Confirm contrast ratios; don't use color alone to convey status.
## Visual principles
80% clean / 20% personality. Natural food photography, warm light, restrained shadows, 16–24px card radius, generous spacing, accessible typography and responsive layouts.
## Components
Button, Card, MealCard, NutritionSummary, PlanTimeline, FoodSearch, PortionSelector, InsightCard, ApprovalSheet, QuotaIndicator, Paywall, FormField, ErrorState, Skeleton, EmptyState, BottomTabs, Toast, Dialog.
## Voice
Supportive, nonjudgmental, concise. Avoid guilt, aggressive streaks, unsupported health promises or clinical certainty.
## States
Design initial/loading/success/empty/offline/error/retry/quota/Plus-gated states for each screen. Include screen-reader labels and minimum target sizes.
