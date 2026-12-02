# ERD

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

## Conceptual ERD
```mermaid
erDiagram
 USERS ||--|| PROFILES : has
 USERS ||--o{ ASSESSMENTS : completes
 ASSESSMENTS ||--o{ ASSESSMENT_ANSWERS : contains
 USERS ||--o{ GOALS : sets
 USERS ||--o{ MEASUREMENTS : records
 USERS ||--o{ USER_ALLERGIES : has
 ALLERGENS ||--o{ USER_ALLERGIES : selected
 USERS ||--o{ USER_DIETARY_RULES : has
 FOODS ||--o{ FOOD_NUTRIENTS : contains
 NUTRIENT_DEFINITIONS ||--o{ FOOD_NUTRIENTS : describes
 FOOD_SOURCES ||--o{ FOODS : sources
 FOODS ||--o{ FOOD_INGREDIENTS : composed_of
 INGREDIENTS ||--o{ FOOD_INGREDIENTS : used_in
 INGREDIENTS ||--o{ INGREDIENT_ALLERGENS : linked
 ALLERGENS ||--o{ INGREDIENT_ALLERGENS : classifies
 USERS ||--o{ MEAL_PLANS : owns
 MEAL_PLANS ||--o{ PLAN_VERSIONS : versions
 PLAN_VERSIONS ||--o{ PLANNED_MEALS : schedules
 FOODS ||--o{ PLANNED_MEALS : references
 USERS ||--o{ FOOD_LOGS : records
 FOODS ||--o{ FOOD_LOGS : logged
 PLANNED_MEALS o|--o{ FOOD_LOGS : optionally_matches
 USERS ||--o{ AI_CONVERSATIONS : starts
 AI_CONVERSATIONS ||--o{ AI_MESSAGES : contains
 USERS ||--o{ AI_USAGES : consumes
 USERS ||--o{ ADAPTATION_ACTIONS : requests
 PLAN_VERSIONS ||--o{ ADAPTATION_ACTIONS : affects
 USERS ||--o{ SUBSCRIPTIONS : owns
 USERS ||--o{ NOTIFICATIONS : receives
 USERS ||--o{ AUDIT_EVENTS : causes
```
## Modeling notes
Food source provenance, units, allergens and ingredient completeness are essential. Use InnoDB tables with `utf8mb4`; choose `BIGINT UNSIGNED` or UUID (`CHAR(36)` / `BINARY(16)`, ordered UUIDv7 preferred for InnoDB clustered index locality) consistently across primary and foreign keys; add FK constraints and indexes on ownership/time; historical plan nutrition snapshots should not change when catalog data is updated. Separate actual food log from plan. See SCHEMA_SPEC.md for MySQL data types, constraints, and columns.

## Billing / quota ERD extension (v1.1)
```mermaid
erDiagram
  users ||--o{ subscriptions : owns
  subscription_plans ||--o{ subscriptions : selected
  subscription_plans ||--o{ plan_entitlements : grants
  users ||--o{ ai_usage_quotas : allocated
  users ||--o{ ai_requests : initiates
  ai_requests ||--o{ ai_usage_records : accounts
  subscriptions ||--o{ payment_transactions : bills
```
See schema extension for columns, keys and constraints.
