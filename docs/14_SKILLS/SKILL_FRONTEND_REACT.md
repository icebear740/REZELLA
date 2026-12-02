# SKILL FRONTEND REACT — WEB FIRST

> Status: Web-first direction LOCKED. React + TypeScript + Vite is the proposed implementation stack.

## Role
Build the public REZELLA website and authenticated responsive web application. Mobile React Native is a later, separate client and must not delay web delivery.

## Required references
`01_PRODUCT/PRD.md`, `01_PRODUCT/MVP_SCOPE_AND_ROADMAP.md`, `02_DESIGN/DESIGN_SYSTEM.md`, `03_ARCHITECTURE/SYSTEM_ARCHITECTURE.md`, `03_ARCHITECTURE/WEB_ARCHITECTURE.md`, `04_DATABASE/SCHEMA_SPEC.md`, `05_API/OPENAPI_CONTRACT.md`, and security documentation.

## Responsibilities
- Public landing, product, how-it-works, pricing, FAQ and legal pages.
- Authenticated responsive dashboard, assessment, planner, food log, progress, AI Coach and account areas.
- Design tokens, reusable accessible components, route protection for UX, API client and typed DTO integration.
- Responsive layouts for mobile browsers, tablets and desktops.

## Workflow
1. Restate scope and acceptance criteria.
2. Inspect API contracts and existing components before implementation.
3. Build reusable components and page layouts from the approved design system.
4. Integrate with Laravel through the versioned API; never access DB directly.
5. Implement loading, error, empty, offline/timeout and success states.
6. Test keyboard, screen-reader semantics, touch targets and responsive breakpoints.
7. Update docs, API contracts and QA notes when behavior changes.

## Hard constraints
- Never put API keys, AI provider credentials, authorization rules or trusted quota logic in browser code.
- Never trust client subscription tier, user ID, nutrition calculation or allergen safety.
- Do not store sensitive health data in URLs, analytics events or browser console.
- Do not implement mobile-native screens in this skill; that belongs to the later mobile milestone.

## Definition of done
Acceptance tests pass; responsive states checked at agreed viewports; accessible interactions; API errors handled; no critical security/privacy issue; docs updated; build and lint pass.
