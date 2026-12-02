# REZELLA — Documentation and Build Guide

> Product blueprint, not an implemented application. **LOCKED delivery order: responsive web first, mobile after web stabilization.**

## What we are building
REZELLA is an adaptive nutrition and lifestyle coach for Gen Z. The web deliverable includes a public marketing/landing website and a signed-in responsive application. Later, a React Native mobile app will use the same Laravel REST API and MySQL database.

## Start here
1. Repository instructions: root `AGENTS.md`.
2. `00_START_HERE/CODEX_SETUP.md`.
3. Product vision, PRD and `01_PRODUCT/MVP_SCOPE_AND_ROADMAP.md`.
4. `03_ARCHITECTURE/SYSTEM_ARCHITECTURE.md` and `WEB_ARCHITECTURE.md`.
5. Database/API/AI/security docs and task-specific skills.

## Target repository
```text
rezella/
├── AGENTS.md
├── docs/
├── apps/
│   ├── web/       # landing + responsive authenticated web
│   └── mobile/    # reserved for after web release
├── backend/       # shared Laravel REST API
├── packages/
│   └── shared/    # platform-neutral types/schemas
├── infra/
└── scripts/
```

## Architecture principles
- One Laravel backend and one MySQL database for web and future mobile.
- All business rules, authorization, nutrition safety, AI quota and subscription entitlements are server-side.
- Web and mobile are clients of versioned APIs; no direct database access.
- AI provider is configurable; credentials remain on backend.
- Free AI Coach quota: 5 successful billable prompts/day. Plus 50/day is proposed and must be validated against cost.

## Build gates
1. Bootstrap repository and local environment.
2. Build backend foundation and web foundation incrementally.
3. Deliver core web journeys and public pages.
4. Complete responsive, accessibility, security and private-beta testing.
5. Release and stabilize web.
6. Start mobile only after the web release gate passes and the user approves.

## Definition of done
No feature is done without API validation, tests, loading/error/empty states, responsive and accessibility checks where relevant, privacy/security review, documentation and rollback plan where applicable.
