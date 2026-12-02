# MVP SCOPE AND ROADMAP — WEB FIRST

> Status: responsive web first and mobile-after are **LOCKED** delivery decisions. Other implementation choices remain PROPOSED until validated. This is a build plan, not a claim that features are implemented.

## Product invariants
- REZELLA is an adaptive nutrition and lifestyle coach for Gen Z; tagline: **Health that fits your life**.
- Core loop: Understand → Plan → Live → Log → Learn → Adapt.
- Never punish deviations or inactivity; planned meals and actual logs are separate historical concepts.
- Assessment may be skipped at registration but is required before generating a planner.
- Allergies and restrictions are hard constraints; missing/uncertain ingredient data blocks safety assertions.
- LLMs propose/explain; deterministic services validate; important changes require approval.
- Free remains useful; Plus sells deeper coaching and premium features, not just prompts.

## Delivery decision
- Phase 1: public marketing/landing website **and** authenticated responsive web application.
- Phase 2: React Native mobile app only after web is stable/released and user approves.
- Both clients use the same Laravel REST API, MySQL database, account identity, domain services, AI Gateway, quota and subscription entitlements.

## MVP capabilities for web
Auth, profile/assessment, curated food catalog, target calculations, seven-day planner, planner approval/versioning, food logs, planned vs actual, safe meal substitution, basic AI Coach, progress, reminders, server-side quota/entitlements foundation. Public landing pages include product, how-it-works, pricing, FAQ and legal/privacy information.

## Proposed post-MVP
Life Context, Root-Cause Coaching, Recovery Mode, Plan Confidence, Weekly Review, Plus billing and advanced substitutions after validation. Friction Map, Adaptive Difficulty, Plan Simulation, photo food recognition, external food discovery, Counterfactual Coach, voice and wearables remain later phases.

## Milestones and exit criteria
### M0 — Repository and local environment
Create monorepo (`apps/web`, `backend`, `packages/shared`, `infra`, `docs`), Git hygiene, local MySQL, Laravel and React web skeletons, `.env.example`, CI, lint/format/test scripts and health endpoint. Do not create mobile app yet.

### M1 — Backend foundation
Laravel API conventions, MySQL migrations, authentication/session design, user ownership policies, validation/error format, API versioning and baseline security tests.

### M2 — Web foundation + public landing
React/TypeScript/Vite, design tokens, responsive navigation/layout, public landing pages, SEO metadata, pricing/FAQ/legal pages, route structure and API client.

### M3 — Account and assessment
Registration/login, profile, assessment flow, constraints/preferences, consent and “This Is You” confirmation before planner generation.

### M4 — Nutrition and planner
Curated nutrition catalog, deterministic rules, target calculations, seven-day planner, substitutions, approval and immutable planner versions.

### M5 — Food log and progress
Food logging, planned-vs-actual comparison, history, basic progress and reminders.

### M6 — AI Coach and monetization foundation
Backend AI Gateway/provider adapter, prompt/context controls, safety validation, usage/cost logs, Free 5 successful billable prompts/day, configurable proposed Plus quota, entitlement checks and budget guard. Do not launch payment processing until pricing/provider/legal decisions are approved.

### M7 — Web quality and private beta
Responsive QA across mobile/tablet/desktop, accessibility, security, performance, backups, monitoring, user testing and bug fixes.

### M8 — Web release gate
Production deployment, rollback/restore verification, operational dashboards, privacy/legal review and stable versioned API documentation.

### M9 — Mobile (future, approval required)
React Native + TypeScript (Expo proposed), secure mobile auth storage, mobile navigation and native UX; consume the same API and domain rules. No second database or duplicate business logic.

## Mobile-start gate
Do not start M9 until M8 exit criteria pass and the user explicitly approves.
