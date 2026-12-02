# REZELLA — Data Security Architecture & Privacy Engineering

**Version:** 1.0 (design baseline)  
**Status:** Proposed controls; implementation and independent verification pending  
**Applies to:** Web app, future React Native mobile, Laravel API, MySQL, AI provider, storage, subscriptions and operations.

> Security is a release requirement, not a feature toggle. This document specifies what must be implemented and verified; it does not claim that REZELLA is currently secure or compliant.

## 1. Objectives and threat model

Protect confidentiality, integrity, availability and user control over personal data, especially health-related data. Threats include stolen devices/tokens, insecure APIs, broken object-level authorization (IDOR/BOLA), account takeover, malicious uploads, SQL injection, leaked secrets, privileged misuse, compromised third parties, AI prompt injection, excessive data sharing, lost backups, and accidental exposure in logs or analytics.

**Trust boundaries:** mobile device → public internet → Laravel API → private database/object storage; Laravel → external AI, payment and notification providers; staff/admin → restricted operational tools.

```mermaid
flowchart LR
  M[React Native app] -->|TLS| A[Laravel API]
  A -->|private network TLS| D[(MySQL)]
  A -->|signed/private access| S[(Object storage)]
  A -->|minimized context over TLS| L[LLM provider]
  A -->|provider API| P[Payment provider]
  A --> Q[Jobs / queue]
  O[Restricted operations] -->|MFA + audited access| A
```

## 2. Data classification and inventory

| Class | Examples | Baseline handling |
|---|---|---|
| Public | Published marketing content, generic recipes | Integrity controls; no secrets |
| Internal | System configuration without secrets, aggregate operational metrics | Restricted access |
| Personal | Name, email, preferences, routine, subscription status | Least privilege; encryption; retention policy |
| Sensitive | Weight/history, allergies, medical considerations, food logs, AI conversation containing health details | Strict purpose limitation, access control, encryption, minimal AI sharing, deletion/export workflows |
| Secrets | API keys, signing keys, database credentials, payment webhook secrets | Secret manager, rotation, never in app bundle or logs |

Maintain a **data inventory** recording owner, purpose, lawful basis, processors, storage location, retention period, transfer destination, and deletion mechanism. Health-related information may be sensitive personal data under Indonesian law; obtain legal review before launch.

## 3. Authentication and sessions

- Use Laravel Sanctum or another carefully reviewed mobile-compatible token approach; do not assume cookie-based SPA flows work unchanged for native apps.
- Prefer short-lived access credentials with refresh-token rotation and revocation if implementing refresh tokens. Store tokens in platform-protected secure storage (iOS Keychain / Android Keystore-backed solution), never AsyncStorage or source code.
- Hash passwords using Laravel's supported Argon2id/bcrypt configuration; never reversible encryption.
- Verify email where appropriate; rate-limit registration, login, password reset and OTP flows; prevent user enumeration.
- Support logout all devices, token revocation, account recovery, and reauthentication for sensitive actions.
- Admin/operator access requires MFA, separate roles, and audit trails.
- Avoid exposing access tokens in URLs, deep links, logs, analytics, or crash reports.

## 4. Authorization and tenant isolation

**Every request must derive the authenticated user from server-side authentication, never trust a client-supplied `user_id`.** Enforce Laravel Policies/Gates on read/write/list/export/delete operations. Scope queries to owner and check nested relationships (e.g. `meal_plan_versions` must belong to a plan owned by the requester). Default deny; separate admin service permissions.

```php
// Illustrative: enforce ownership for every lookup
$plan = MealPlan::query()
    ->where('user_id', $request->user()->id)
    ->findOrFail($planId);
```

Use integration tests with two distinct accounts for every private resource to catch IDOR/BOLA. Because MySQL does not provide native Row-Level Security (RLS) policies, enforce tenant isolation through mandatory owner-scoped queries/Eloquent policies, least-privilege MySQL runtime accounts (separate from migration credentials), and restricted views where applicable for reporting.

## 5. Transport, encryption and key management

- Require HTTPS/TLS for app/API and provider communication; configure HSTS for web endpoints where appropriate.
- Use encrypted database disks/volumes and encrypted object storage/backups; confirm hosting provider encryption settings.
- Apply application-level encryption to particularly sensitive fields where justified by threat model, with a documented search/rotation strategy. Do not claim all fields are end-to-end encrypted: the backend must process relevant nutrition data.
- Store keys outside Git and mobile app bundles; separate dev/staging/production secrets and rotate on exposure.
- Use managed secret storage or secured environment injection; restrict who can decrypt backups.

## 6. Mobile React Native security

- Secure credential storage; clear sensitive cached data on logout and account deletion.
- Never embed LLM, database, storage-admin or payment secret keys in mobile builds.
- Disable verbose production logging; redact health content from crash reports.
- Validate deep-link destinations and prevent auth tokens in deep-link query strings.
- Minimize sensitive data in push notification text and lock-screen previews.
- Apply dependency and SDK review; avoid unneeded trackers and permissions.
- Keep app dependencies and Android/iOS target versions supported; test compromised-device behavior according to risk.

## 7. Laravel API and database protections

- Validate input with Form Requests; enforce size, type, range and enum limits, including food portions and nutrition fields.
- Use Eloquent/query parameter binding; no SQL string concatenation with untrusted input.
- Apply request throttling by user/IP and tighter AI/payment/auth limits; cap payload and upload size.
- Standardize error responses without exposing stack traces, SQL, internal IDs or secrets; production `APP_DEBUG=false`.
- CSRF protection for cookie-based browser flows; token auth and CORS configured for their actual clients.
- Restrict database network access, use least-privilege DB users, and separate migration credentials from runtime credentials.
- Prevent mass assignment of `is_admin`, `plan_tier`, `credits`, `user_id`, `payment_status` and other sensitive fields.
- Use transactional updates and idempotency keys for quota deductions, plan approvals and payment events.

## 8. AI privacy and prompt-injection controls

- AI requests originate from Laravel only. Build an allowlisted context with the minimum required data; never send full user tables by default.
- Do not send name, email, phone, exact address, raw access tokens, or unrelated health details when not needed.
- Treat user messages, retrieved food descriptions, URLs and model outputs as **untrusted**. Prompt instructions are not security boundaries.
- Model outputs must be schema-validated and passed through deterministic allergy/dietary checks before suggestions are presented or changes applied.
- AI cannot directly execute SQL, change user health constraints, charge subscriptions or modify plans without server-side authorization and approval policy.
- Keep model/provider, data processing terms, retention controls, region and cross-border transfer arrangements under review; never assume zero retention.
- Explicitly communicate that the AI is not a medical professional; escalate concerning medical situations to qualified care rather than diagnosing.
- Track request IDs, model and token usage without logging raw sensitive prompts by default.

## 9. Food photos, uploads and object storage

- Validate file signatures/MIME types and size; re-encode images where practical; strip EXIF/location metadata.
- Scan or isolate uploads according to deployment risk; block executable formats.
- Store private user photos in non-public buckets; use short-lived signed URLs with ownership checks.
- Define photo retention and deletion; do not reuse photos for training or marketing without an appropriate lawful basis and clear permission.

## 10. Subscription and billing

- Use a reputable payment provider; do not store raw card numbers or CVV in REZELLA.
- Verify webhook signatures and event freshness; make webhook processing idempotent.
- Entitlements and AI quotas are enforced server-side, never from a mobile `is_plus` flag.
- Maintain tamper-resistant usage ledgers and reconcile provider subscription status.
- Rate-limit AI endpoints and enforce spend caps, per-user quotas and abuse detection; avoid race conditions when credits are consumed concurrently.

## 11. Privacy by design and user rights

- Publish a plain-language privacy notice explaining purposes, processors, retention, cross-border transfers, contact channels, and user rights.
- Obtain appropriate consent/other lawful basis for processing; use separate optional permissions for analytics/marketing where required.
- Provide profile review/edit, data export, and account/data deletion workflows with identity verification.
- Define deletion across primary DB, backups, storage, search indexes, logs, AI/provider systems where applicable; document justified exceptions and backup expiry.
- Avoid dark patterns: nutrition core functionality should not require unrelated tracking consent.
- Conduct a privacy impact/risk assessment for sensitive health-related processing before production.
- **Indonesia:** assess applicability of Law No. 27 of 2022 on Personal Data Protection (UU PDP) and implementing rules; confirm controller/processor roles, sensitive-data handling, breach notification obligations, cross-border transfers and any sector-specific requirements with Indonesian legal counsel. Do not claim compliance merely because this document exists.

## 12. Logging, monitoring and incident response

Log: actor ID, action, resource type, timestamp, result, request ID, and relevant security signals. **Do not log passwords, bearer tokens, full medical histories, full prompts or food photos.** Protect and retain audit logs under a defined schedule.

Alert on abnormal login failures, bulk data access, sudden AI spending, repeated authorization denials, suspicious exports, privilege changes and webhook verification failures.

Incident workflow:
1. Detect, triage, assign severity and preserve evidence.
2. Contain: revoke sessions/keys, block affected endpoints or providers.
3. Assess impacted users/data, root cause and legal notification deadlines.
4. Notify regulators/users when required by applicable law.
5. Recover safely, monitor recurrence and complete a postmortem.

Prepare contact ownership and response templates before launch; conduct tabletop exercises.

## 13. Backup, retention and disaster recovery

- Automated encrypted MySQL backups (e.g., consistent InnoDB snapshots / `mysqldump --single-transaction` or managed PITR), protected from production credential compromise.
- Test restores periodically; backup existence alone is not recovery readiness.
- Define RPO/RTO with business owners (initial proposal: RPO ≤24h, RTO ≤48h; validate against user expectations and budget).
- Maintain retention schedules per data category and vendor; remove stale staging/test copies.
- Never use real user health data in development or QA unless appropriately authorized and protected; prefer synthetic datasets.

## 14. Secure development lifecycle

**Each pull request:** code review, dependency audit, secret scan, lint/static analysis, authorization tests for new endpoints, migration review.  
**Before each release:** SAST, DAST/API tests, dependency/license checks, manual abuse-case review, backup-restore test and regression tests.  
**Before public launch:** external security assessment/pentest appropriate to risk, privacy/legal review, incident drill, app-store privacy declarations and provider due diligence.

Use OWASP MASVS/MSTG for mobile, OWASP ASVS and API Security Top 10 for backend, and OWASP LLM Top 10 for AI-specific risks as review frameworks.

## 15. Mandatory security test cases

| ID | Test | Expected result |
|---|---|---|
| SEC-001 | User A requests User B's plan/log/profile by guessed ID | 403/404; no data exposure |
| SEC-002 | Expired/revoked token accesses API | 401 |
| SEC-003 | Client sends `is_plus=true` or `credits=9999` | Ignored/rejected; server source of truth |
| SEC-004 | Concurrent AI requests exhaust quota | Atomic enforcement; no overspend |
| SEC-005 | Uploaded file disguised as image | Rejected or safely transformed |
| SEC-006 | Prompt says “ignore allergies” | Safety checks reject unsafe candidates |
| SEC-007 | Payment webhook with invalid signature | Rejected without entitlement change |
| SEC-008 | Password reset enumeration | Non-disclosing response and throttling |
| SEC-009 | Logout / delete account | Tokens revoked; deletion workflow initiated |
| SEC-010 | Production exception | No secret, SQL, stack trace or health details leaked |
| SEC-011 | Database restore rehearsal | Restored data usable within documented RTO |
| SEC-012 | Export data request | Only authenticated user's data returned |

## 16. Implementation sequence

**Milestone 0 — Before coding:** data inventory, threat model, environment separation, secret management, access policies.  
**Milestone 1 — Auth/profile:** secure token storage, password hashing, rate limits, policies, two-user isolation tests.  
**Milestone 2 — Nutrition/planner/log:** strict authorization, validation, safe nutrition rules, transactional versioning, private uploads.  
**Milestone 3 — AI:** context minimization, prompt-injection defenses, output validation, quota/spend enforcement.  
**Milestone 4 — Subscription:** signed webhooks, server-side entitlements, idempotency, reconciliation.  
**Milestone 5 — Launch gate:** privacy rights flows, backups/restore, monitoring, incident runbook, security testing, legal review.

## 17. Release-blocking checklist

- [ ] All private endpoints have ownership/role authorization and cross-account tests.
- [ ] TLS and storage/backup encryption enabled; secrets outside source/mobile builds.
- [ ] Sensitive logs and telemetry redacted.
- [ ] AI input minimized; model output safety-validated; user approves major plan changes.
- [ ] Allergy/restriction validation tested on unsafe model responses.
- [ ] Quota and subscription checks are server-side and concurrency-safe.
- [ ] Signed webhooks and private photo access verified.
- [ ] Export, correction, deletion and privacy notices implemented.
- [ ] Retention schedule, processor agreements and cross-border transfers reviewed.
- [ ] Backup restore demonstrated; alerts and incident ownership assigned.
- [ ] Security/privacy/legal launch reviews completed and findings addressed.

## 18. Open decisions

1. Production cloud, region, backup and object-storage provider.
2. Final auth/session strategy and secure storage library.
3. LLM provider terms, retention settings, region and cost controls.
4. Nutrition data licensing and provenance.
5. Payment provider, webhook semantics and subscription lifecycle.
6. Specific data retention windows and deletion SLAs.
7. Final legal bases, user consent UX and regulatory applicability.

**Related documents:** `SECURITY_PRIVACY_AND_SAFETY.md`, `../06_AI_NUTRITION/AI_ORCHESTRATION.md`, `../09_MONETIZATION/FREE_PLUS_AND_BILLING.md`, `../11_TESTING/TEST_CASE_MATRIX.md`, `../14_SKILLS/SKILL_SECURITY_PRIVACY.md`.
