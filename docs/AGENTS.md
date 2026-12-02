# AGENTS.md — REZELLA Codex Instructions

You are implementing REZELLA, an adaptive nutrition and lifestyle product. The approved delivery order is **responsive web first, mobile after web is stable**. Read `docs/00_START_HERE/CODEX_SETUP.md`, `docs/01_PRODUCT/PRD.md`, `docs/01_PRODUCT/MVP_SCOPE_AND_ROADMAP.md`, `docs/03_ARCHITECTURE/SYSTEM_ARCHITECTURE.md`, `docs/03_ARCHITECTURE/WEB_ARCHITECTURE.md`, and task-specific skill files before making changes.

## Locked product and platform decisions
- Product: REZELLA, tagline **Health that fits your life**.
- Web scope: public marketing/landing website **and** authenticated responsive web application.
- Web first: implement and stabilize web before starting mobile application development.
- Web frontend: React + TypeScript + Vite; Tailwind CSS is the proposed styling system.
- Backend: Laravel REST API; database: MySQL (8.0+ / 8.4 LTS, InnoDB).
- Future mobile: React Native + TypeScript (Expo proposed), consuming the **same versioned Laravel API** and same user accounts/data.
- One backend and one database; do not create a second mobile backend or duplicate business rules.
- Free AI Coach: **5 successful billable user prompts/day**. Plus: **proposed 50/day**, configurable and subject to cost validation.
- AI provider/model must be configurable. No provider API keys in web/mobile bundles.
- Laravel owns authorization, entitlements, quotas, budget caps and all trusted mutations.
- Allergies and dietary restrictions are hard safety constraints; unknown ingredients/allergens cannot be marked safe.
- LLMs propose/explain; deterministic services validate; material plan changes require user approval.
- Keep planned meals separate from actual food logs; preserve planner versions and historical records.

## Architecture boundaries
- `apps/web`: public landing pages and authenticated responsive web application.
- `apps/mobile`: reserved for the later React Native application; do not scaffold or implement it during web-first milestones unless explicitly requested.
- `backend`: Laravel API, domain services, auth, AI gateway, quota/entitlement logic.
- `packages/shared`: only platform-neutral TypeScript contracts, schemas and constants that can safely be shared. Never put secrets or authorization logic here.
- `infra`: local development, CI, deployment and operational configuration.
- MySQL is the source of truth. Web and future mobile must use APIs rather than directly accessing the database.

## Non-negotiable rules
- Never trust client-supplied user ID, subscription tier, quota balance, nutrition values or ownership.
- Laravel checks entitlements, rate limits, quota and budget caps atomically.
- AI never writes directly to the database.
- Minimize health data sent to AI and logs; do not use real PII in fixtures/tests.
- No hardcoded secrets, fabricated nutrition facts, fake successful test claims, or production migrations without authorization.
- Follow documentation statuses: LOCKED / PROPOSED / FUTURE. Ask before changing unresolved product decisions.

## Working process
1. Summarize task scope and inspect existing code/contracts.
2. Plan small, reviewable changes with acceptance criteria.
3. Implement typed contracts, validation, authorization, migrations and tests.
4. Run relevant formatting, static analysis, unit/integration and build checks.
5. Report changed files, exact commands/results, assumptions and outstanding risks.
6. Update Markdown docs whenever behavior, API, schema or architecture changes.
7. Do not begin mobile implementation until the web release gate is met and the user approves the mobile milestone.

## Source of truth
Product: `docs/01_PRODUCT/PRD.md`; scope/order: `docs/01_PRODUCT/MVP_SCOPE_AND_ROADMAP.md`; architecture: `docs/03_ARCHITECTURE/SYSTEM_ARCHITECTURE.md` and `WEB_ARCHITECTURE.md`; API: `docs/05_API/OPENAPI_CONTRACT.md`; AI quota: `docs/06_AI_NUTRITION/AI_CREDITS_AND_EVALUATION.md`; monetization: `docs/09_MONETIZATION/FREE_PLUS_AND_BILLING.md`; security: `docs/10_SECURITY/DATA_SECURITY_ARCHITECTURE.md`.
