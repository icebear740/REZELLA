# LARAVEL BACKEND GUIDE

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

## Structure
`app/Domain/{Identity,Assessment,Nutrition,Planning,Logging,Progress,AI,Entitlements,Notifications}` with Actions, DTOs, Services, Policies, Rules and Events; controllers thin; FormRequests validate; API Resources serialize.
## Commands/workflow
Initialize project with currently supported Laravel/PHP versions; configure MySQL (8.0+ / 8.4 LTS, InnoDB, `utf8mb4`), migrations, test DB, Sanctum/token auth, queue and scheduler. Use factories and idempotent seeders.

## MySQL database configuration (Laravel)
Configure `.env` and `config/database.php` for MySQL with strict mode, InnoDB, `utf8mb4`, and UTC connection timezone:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rezella
DB_USERNAME=rezella_app
DB_PASSWORD=
```
In `config/database.php` under `connections.mysql`, keep `'charset' => 'utf8mb4'`, `'collation' => 'utf8mb4_0900_ai_ci'` (or `'utf8mb4_unicode_ci'`), `'strict' => true`, `'engine' => 'InnoDB'`, and `'timezone' => '+00:00'`; configure `MYSQL_ATTR_SSL_CA` for TLS in staging/production.
## Core actions
ConfirmAssessment; GeneratePlanDraft; ApprovePlanVersion; LogFood; ProposeMealSubstitution; ApproveAdaptation; GetProgress; SendCoachRequest; ReserveAIQuota.
## Transactions
Approve plan version and adaptation atomically with InnoDB row locking (`lockForUpdate()`) and version checks. AI calls happen outside long-lived DB transactions. Use idempotency keys for create/charge operations.
## Tests
Unit tests for rule engine and calculations; feature tests for ownership, auth, quota, plan state, rollback, unknown allergen data; contract tests for mobile API.

## AI quota implementation note (v1.1)
Implement AIQuotaService, EntitlementService, AIRequestLedger, ProviderAdapter, BudgetGuard and idempotency middleware; concurrency-test quota reservation and refund. Free 5/day, Plus proposed 50/day, both configurable in database.
