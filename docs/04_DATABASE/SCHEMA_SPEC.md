# SCHEMA SPEC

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

## Conventions
MySQL 8.0+ / 8.4 LTS (**LOCKED**), InnoDB storage engine, `utf8mb4` character set (`utf8mb4_0900_ai_ci` or `utf8mb4_unicode_ci` collation), strict SQL mode enabled; UUID PK proposed (`CHAR(36)` via Laravel `$table->uuid('id')->primary()` or `BINARY(16)`, using ordered UUIDv7 to minimize InnoDB clustered index fragmentation); `created_at`, `updated_at` and event timestamps stored as `DATETIME` (or `DATETIME(6)`) in UTC (avoiding MySQL `TIMESTAMP` 2038 limits) with calendar dates as `DATE`; `deleted_at` only where justified; money as `BIGINT` minor units + `CHAR(3)` currency; quantities as `DECIMAL(p, s)`, never `FLOAT`/`DOUBLE` for stored nutrition amounts; native MySQL `JSON` only for snapshots/metadata, not replacing relational constraints (use generated columns with B-Tree indexes if querying JSON fields is ever required).
## Tables (key columns)
| Table | Key fields | Constraints / notes |
|---|---|---|
| users | id, email, password_hash, email_verified_at, status | unique normalized email |
| profiles | id, user_id, display_name, birth_date, height_cm, timezone | unique user_id |
| goals | id, user_id, type, target_weight_kg, effective_from, status | validate target applicability |
| measurements | id, user_id, weight_kg, measured_at | immutable measurement history |
| assessments | id, user_id, version, status, confirmed_at, snapshot_json | required before planning |
| assessment_answers | id, assessment_id, question_key, answer_json | validated schema |
| allergens | id, code, name | canonical controlled vocabulary |
| user_allergies | user_id, allergen_id, severity_note | unique pair |
| user_dietary_rules | id, user_id, rule_code, details_json | hard vs preference flag |
| health_constraints | id, user_id, category, details_encrypted, reviewed_at | sensitive, access restricted |
| food_sources | id, name, license, url, imported_at, revision | licensing provenance |
| foods | id, source_id, source_external_id, name, serving_g, verified_at, ingredient_completeness | unique source key |
| ingredients | id, name, taxonomy_code | controlled aliases |
| food_ingredients | food_id, ingredient_id, quantity_g, completeness | unique pair if recipe model allows |
| ingredient_allergens | ingredient_id, allergen_id, evidence | conservative checks |
| nutrient_definitions | id, code, name, unit | e.g. kcal, g, mg |
| food_nutrients | food_id, nutrient_id, amount_per_100g, quality_flag | unique pair |
| meal_plans | id, user_id, start_date, end_date, active_version_id, status | owner and effective range |
| plan_versions | id, meal_plan_id, version_number, assessment_id, status, nutrition_snapshot_json, approved_at | unique plan/version |
| planned_meals | id, plan_version_id, planned_for, meal_type, food_id, portion_g, nutrition_snapshot_json, notes | index version/date |
| food_logs | id, user_id, planned_meal_id nullable, food_id nullable, custom_food_snapshot_json, portion_g, eaten_at, nutrition_snapshot_json, source, status | user-owned, no implicit plan mutation |
| adaptation_actions | id, user_id, from_plan_version_id, to_plan_version_id nullable, reason_code, proposal_json, status, approved_at | approval + audit |
| ai_conversations | id, user_id, context_type, created_at | ownership |
| ai_messages | id, conversation_id, role, redacted_content, created_at | minimize sensitive retention |
| ai_insights | id, user_id, insight_type, evidence_json, confidence_label, status | distinguish inference from fact |
| ai_usages | id, user_id, request_key, feature, model, input_tokens, output_tokens, credits, estimated_cost_minor, status, created_at | unique request key |
| subscription_plans | id, code, features_json, quota_policy_json, active | server-defined |
| subscriptions | id, user_id, plan_id, provider, provider_subscription_id, status, current_period_end | verified webhooks |
| notifications | id, user_id, type, scheduled_for, status, delivered_at | user settings respected |
| audit_events | id, actor_user_id, entity_type, entity_id, action, safe_metadata_json, created_at | no secrets/medical content |
## Indexing and integrity
Unique: email (normalized lowercase in application + case-insensitive `utf8mb4` collation), assessment version per user, plan version per plan, AI request key. Index `(user_id, event_date)` on measurements/logs/usages. Use FK `ON DELETE` rules intentionally; cascade only for user-owned child data where deletion policy permits. Because MySQL InnoDB does not support deferrable foreign keys, make `meal_plans.active_version_id` nullable, add its FK in a follow-up `ALTER TABLE` after `plan_versions` exists, and update it inside a transaction. Because MySQL does not support partial unique indexes, enforce at most one active version per plan via `meal_plans.active_version_id` and/or a generated column (`IF(status = 'ACTIVE', meal_plan_id, NULL)`) with a `UNIQUE` index. Use InnoDB `CHECK` constraints (supported in MySQL 8.0.16+ / 8.4 LTS) for non-negative quantities/counts and transactional row locks (`SELECT ... FOR UPDATE` / Laravel `lockForUpdate()`) for plan activation and quota consumption.
## Migration strategy
Additive migrations → backfill → dual-read/write when needed → contract; test rollback and backups. Never assume a migration should mutate production user data automatically.

## AI billing extension (v1.1)
Add `subscription_plans`, `plan_entitlements`, `ai_usage_quotas`, `ai_requests`, `ai_usage_records`, `payment_transactions` per `../06_AI_NUTRITION/AI_CREDITS_AND_EVALUATION.md`. Enforce unique idempotency keys and period quota rows; transactional reservation/settlement; index `(user_id, period_start)`; avoid logging raw health prompts in cost ledger.
