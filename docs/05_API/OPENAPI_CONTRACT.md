# OPENAPI CONTRACT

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

## Contract conventions
Base `/api/v1`; JSON; bearer token; ISO-8601 timestamps UTC; request IDs; pagination cursors; stable error envelope `{code,message,details,request_id}`; 401 unauthenticated, 403 forbidden, 409 version conflict, 422 validation, 429 quota/rate limit.
## Endpoints
| Method | Path | Description |
|---|---|---|
| POST | /auth/register | register |
| POST | /auth/login | authenticate |
| POST | /auth/logout | revoke token |
| GET/PATCH | /me | profile |
| GET/POST | /assessments | list/create draft |
| PATCH | /assessments/{id} | update answers |
| POST | /assessments/{id}/confirm | confirm snapshot |
| GET | /foods?query= | search vetted catalog |
| GET | /foods/{id} | nutrients/provenance |
| POST | /plans/generate | create draft candidate |
| GET | /plans/current | current plan |
| GET | /plans/history | past versions |
| GET | /plans/{id}/versions/{version} | version detail |
| POST | /plans/{id}/versions/{version}/approve | activate with version precondition |
| POST | /plans/{id}/adaptations | propose substitution |
| POST | /adaptations/{id}/approve | apply atomically |
| POST/GET | /food-logs | create/list actual |
| PATCH/DELETE | /food-logs/{id} | edit/delete with audit |
| GET | /progress/summary | calculated aggregates |
| POST | /ai/chat | contextual bounded coach |
| GET | /ai/usage | quota and reset |
| GET | /entitlements | features by plan |
| GET/PATCH | /notification-preferences | preferences |
| GET | /account/export | request export |
| DELETE | /account | initiate deletion workflow |
## Example generate request
```json
{"assessment_id":"uuid","start_date":"2026-10-19","days":7,"idempotency_key":"uuid"}
```
## Example response
```json
{"plan_id":"uuid","version":1,"status":"DRAFT","warnings":[],"meals":[],"nutrition_sources":[]}
```
## Required backend checks
Ownership on every resource; idempotency on writes; atomic approval; nutrition/allergen validation; quota checks and billing-safe accounting. Generate machine-readable OpenAPI YAML from implementation as contract is stabilized.
