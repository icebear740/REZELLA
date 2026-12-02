# SYSTEM ARCHITECTURE — WEB FIRST, MOBILE AFTER

> Status: Product direction **LOCKED** (responsive web first; mobile after web stabilization). Implementation stack items marked PROPOSED remain subject to validation. This is a build specification, not proof of implementation.

## Product invariants
- REZELLA is an adaptive nutrition and lifestyle coach for Gen Z; tagline: **Health that fits your life**.
- Core loop: Understand → Plan → Live → Log → Learn → Adapt.
- Never punish deviations or inactivity; planned meals and actual logs are separate historical concepts.
- Assessment may be skipped at registration but is required before generating a planner.
- Allergies and restrictions are hard constraints; unknown ingredient/allergen data blocks automatic safety assertions.
- LLMs propose/explain, deterministic services validate, and important changes require explicit user approval.
- Free is useful; Plus offers deeper personalization and premium capabilities, not only more prompts.

## Locked platform strategy
1. **Web first:** deliver a public marketing/landing website and authenticated responsive web application.
2. **Mobile later:** after web stabilization/release, build React Native mobile as another API client.
3. **Shared backend:** one Laravel REST API and one MySQL database for web and mobile. No separate mobile business logic or database.
4. **Shared contracts:** versioned API contracts; optional platform-neutral TypeScript types/schemas in `packages/shared`.

## Proposed stack
- Web: React + TypeScript + Vite; Tailwind CSS proposed.
- Backend: Laravel REST API + PHP.
- Database: MySQL (8.0+ / 8.4 LTS, InnoDB, `utf8mb4`) — **LOCKED**.
- Queue/cache/rate limiting: Redis where operationally justified.
- Future mobile: React Native + TypeScript; Expo proposed.
- Storage: private S3-compatible object storage for user uploads.
- AI: provider adapter behind Laravel AI Gateway; vetted nutrition catalog and deterministic Rule Engine.
- Deployment: web static assets/CDN or supported web host; Laravel API on application hosting; managed MySQL preferred for production. Exact vendors/regions are open decisions.

## High-level context
```mermaid
flowchart TB
  Visitor[Public visitor] --> Web[REZELLA Web: landing + responsive app]
  User[Authenticated user] --> Web
  Web -->|HTTPS, versioned REST API| API[Laravel API]
  FutureMobile[Future React Native app] -. after web release .->|same API| API
  API --> DB[(Shared MySQL)]
  API --> Rules[Deterministic nutrition rules]
  API --> Catalog[Vetted nutrition catalog]
  API --> Gateway[AI Gateway / Orchestrator]
  Gateway --> Provider[Configurable LLM provider]
  API --> Queue[Queue / notifications]
  API --> Storage[Private object storage]
```

## Monorepo boundaries
```text
rezella/
├── AGENTS.md
├── docs/
├── apps/
│   ├── web/       # landing + authenticated responsive web
│   └── mobile/    # reserved until web release gate
├── backend/       # Laravel API and domain services
├── packages/
│   └── shared/    # API DTO types, validation schemas, constants
├── infra/         # local services, CI/CD and deployment
└── scripts/
```
The web app must not connect directly to MySQL. Shared package must not contain secrets, authorization decisions or server-only logic.

## Backend responsibilities
- Authentication, session/token lifecycle and account ownership.
- Assessment, profile, constraints, nutrition catalog, planner/versioning, food logs, progress.
- AI orchestration, provider selection, token/cost tracking, quota and budget enforcement.
- Subscription entitlements, audit events, notifications and data export/deletion workflows.
- API validation, authorization policies, idempotency, rate limits and observability.

## Client responsibilities
- Public landing pages, SEO metadata and calls to action.
- Responsive authenticated UX, form validation for usability, loading/error/empty states and accessible interactions.
- Display server-calculated nutrition, entitlements, quota and planner outcomes.
- Never make trusted decisions about ownership, pricing, subscription, quota, allergen safety or nutrition calculations.

## Authentication and API design
- Public landing pages do not require authentication.
- Authenticated web uses a reviewed secure session strategy (e.g. Laravel Sanctum with secure, HttpOnly, SameSite cookies when deployed same-site); configure CSRF protections and CORS deliberately.
- Future mobile will use a mobile-appropriate token flow and secure OS storage; do not assume browser cookies are the mobile auth mechanism.
- Version API under `/api/v1`; document request/response schemas and error format in OpenAPI.
- Enforce authorization on every user-owned resource to prevent BOLA/IDOR.

## AI and monetization
- Free AI Coach: 5 successful billable user prompts/day. Plus: proposed 50/day, configurable and subject to measured unit economics.
- Count billable interactions server-side; define what qualifies as a prompt and how failed requests/refunds work.
- Apply per-user rate limits, token caps, monthly budget guard, provider timeouts and cost logs.
- The same quota/entitlement rules apply regardless of whether request originates from web or future mobile.
- AI provider credentials remain exclusively on the backend.

## Trust boundaries and write path
Web/mobile clients are untrusted. Server owns authorization, entitlements, quotas, rule validation and mutations. AI has no direct DB write permission. Minimize sensitive data sent to providers.

Write path: validate → authenticate/authorize → fetch consistent snapshot → deterministic constraints → optional AI proposal → validate output → request approval for material changes → transactional persistence → audit event → response.

## Web-first release gate before mobile
- Public landing and authenticated core web flows deployed and usable at mobile/tablet/desktop widths.
- Auth, account ownership, API contracts and migrations stable.
- Core product flows pass acceptance and security tests.
- Monitoring, backups, error reporting and rollback procedure verified.
- API versioning and documented contracts ready for a second client.
- User explicitly approves starting mobile milestone.

## Reliability
Timeout/retry with idempotency keys, circuit breaker for AI outages, database transactions, queue retry/dead-letter strategy, backup/restore drills, API versioning and health/readiness endpoints.
