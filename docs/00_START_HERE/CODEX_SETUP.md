# Codex Setup — REZELLA Web First

## Approved delivery strategy
Build **one public landing website plus one authenticated responsive web application first**. Stabilize and release the web product. Only then begin the React Native mobile application. Both clients will use one Laravel REST API and one MySQL database.

## Repository layout
```text
rezella/
├── AGENTS.md
├── README.md
├── docs/
├── apps/
│   ├── web/                 # React + TypeScript + Vite; landing + app
│   └── mobile/              # reserved for later React Native + Expo
├── backend/                 # Laravel REST API
├── packages/
│   └── shared/              # platform-neutral TS contracts/schemas only
├── infra/                  # Docker/local services/deployment
├── scripts/
└── .github/workflows/
```
Do not scaffold `apps/mobile` during the web-first phase unless the user explicitly asks. It is shown to communicate the intended final monorepo shape.

## Local prerequisites
- Git and a code editor with Codex.
- Node.js LTS and npm (or the package manager selected at repository bootstrap).
- PHP version supported by the selected Laravel release and Composer.
- MySQL supported version (8.0+ / 8.4 LTS with InnoDB and `utf8mb4`); optional Docker for repeatable local services.
- Browser for responsive and accessibility testing.
- Android Studio/JDK are **not required yet**; install them when the mobile milestone approaches.

## First-time repository setup
1. Create the `rezella` repository folder.
2. Extract this documentation pack into `docs/` and copy root `AGENTS.md` into repository root.
3. Initialize Git and add `.gitignore` before creating app environments. Never commit `.env`, API keys, private keys, health data or production data.
4. Open the repository root in Codex. Ask Codex to read `AGENTS.md`, `docs/00_START_HERE/README.md`, PRD, MVP roadmap, both architecture docs, API contract, security docs and relevant skills.
5. Ask for a proposed plan before any file changes.
6. Implement Milestone 0 only: monorepo scaffold, local MySQL, Laravel API skeleton, React web skeleton, env examples, lint/format/test commands and CI.
7. Do not integrate live AI billing or payment processing in bootstrap.

## First Codex prompt
> Read AGENTS.md and the relevant docs. Our locked strategy is public landing website + responsive authenticated web application first, followed by mobile only after web is stable. Use React + TypeScript + Vite for `apps/web`, Laravel REST API for `backend`, and MySQL. Prepare a monorepo structure with `apps/web`, `backend`, `packages/shared`, `infra`, and docs. Keep `apps/mobile` reserved; do not implement it now. First inspect the repository and propose Milestone 0 changes, dependencies, acceptance criteria and commands. Do not edit files until I approve the plan.

## Milestones
- M0: repository, tooling, local environment, CI and health checks.
- M1: Laravel foundation, MySQL, API conventions, auth and user ownership.
- M2: web foundation, public landing pages, design system, responsive shell and routing.
- M3: assessment/profile and onboarding web flows.
- M4: nutrition catalog, deterministic rules and planner APIs/UI.
- M5: food logging, planned-vs-actual, progress and history.
- M6: AI Gateway, provider adapter, safety validation and Free quota (5/day); Plus quota configurable.
- M7: responsive QA, accessibility, security, observability and private beta.
- M8: web release gate, production deployment and operational verification.
- M9: only after M8 passes and user approves: React Native + Expo client using the existing API/auth/data model.

## Definition of done
Every milestone has passing relevant tests, documented manual QA, responsive checks where relevant, API/schema docs, security review, and a report of known gaps. A feature is not considered implemented merely because a design or document exists.
