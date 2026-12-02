# SKILL SUBSCRIPTION BILLING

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

## Role
Own entitlements, quotas and future billing.
## Required references
`01_PRODUCT/PRD.md`, `03_ARCHITECTURE/SYSTEM_ARCHITECTURE.md`, `04_DATABASE/SCHEMA_SPEC.md`, `05_API/OPENAPI_CONTRACT.md`, plus related domain documents.
## Workflow
1. Restate requirement and acceptance criteria.
2. Inspect existing code/contracts and identify dependencies.
3. Propose minimal implementation and migration strategy.
4. Implement with clear interfaces and traceable tests.
5. Verify security, nutrition safety, errors and accessibility where relevant.
6. Update docs, decision log and changelog.
## Implementation guidance
Implement server-side credit ledger, atomic reservations, verified provider events, upgrade/downgrade and restore.
## Hard constraints
Never grant paid access on unverified client receipts.
## Deliverables
Code/design, tests, API/schema updates, manual QA notes, risks, rollback plan when applicable.
## Definition of done
All acceptance tests pass, no critical safety/security issue, docs updated, changes reviewed.
