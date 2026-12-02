# WEB ARCHITECTURE — LANDING + RESPONSIVE APPLICATION

> Status: **LOCKED** scope (public landing plus authenticated responsive web); implementation details are proposed until bootstrap.

## Application areas
1. **Public website:** home/landing, product explanation, how it works, pricing, FAQ, legal/privacy pages, signup/login calls to action. Optimize metadata, performance, accessibility and search indexing.
2. **Authenticated application:** onboarding/assessment, dashboard, planner, food log, progress, AI Coach, account/profile and subscription.

## Proposed frontend stack
- React + TypeScript + Vite.
- Tailwind CSS proposed for responsive styling, with centralized design tokens.
- React Router (or equivalent) for public and authenticated routes.
- Server state via a query/cache library selected during M0; avoid duplicating server state in global stores.
- Forms with schema-based validation; server remains authoritative.
- API client centralizes base URL, auth/CSRF handling, typed responses, retries and error mapping.

## Route outline
```text
/                         public landing
/how-it-works             public
/pricing                  public
/faq                      public
/privacy                  public
/terms                    public
/login                    auth public
/register                 auth public
/app                      authenticated dashboard
/app/assessment           authenticated
/app/planner              authenticated
/app/log                  authenticated
/app/progress             authenticated
/app/coach                authenticated
/app/account              authenticated
/app/subscription         authenticated
```
Routes may evolve with UX research; enforce access on backend regardless of route guards.

## Responsive behavior
- Mobile browser, tablet and desktop are first-class web targets.
- Use content-first breakpoints and fluid layouts; avoid desktop-only navigation or fixed-width screens.
- Validate common viewport widths and keyboard/touch interactions.
- Responsive web is not the same deliverable as native mobile; do not claim app-store functionality from a browser layout.

## Design system
Centralize colors, typography, spacing, radii, shadows, breakpoints and component variants. Follow REZELLA's warm natural wellness direction: ivory/cream surfaces, muted sage/deep green accents, accessible contrast, clear data hierarchy and calm non-judgmental language. Avoid hardcoding visual values across pages.

## API integration
- All private data comes from Laravel APIs; no direct DB access.
- Use `/api/v1` contracts and typed DTOs.
- Handle 401/403/404/409/422/429/5xx consistently.
- Display server-derived quota and entitlement values; never infer Plus status from local storage.
- Use idempotency keys for retryable mutations where defined.

## Security
- Keep secrets and AI provider keys on backend only.
- Use secure HttpOnly cookies and CSRF protections for same-site session auth if selected; configure CORS narrowly.
- Sanitize/render user-generated content safely; prevent XSS and open redirects.
- Avoid sensitive health details in URLs, analytics, browser logs and push/email content.
- Apply CSP and security headers in production.

## Quality gates
Responsive visual QA, accessibility checks, keyboard navigation, form/error states, loading/empty states, browser compatibility, API integration tests, Lighthouse/performance review and security checks.
