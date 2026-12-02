# INTEGRATION AND ERRORS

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

## Client handling
Central API client with auth token injection, request ID, abort/timeout, retry only safe operations or idempotent requests. Refresh/re-login on 401. Show useful user-friendly errors without leaking internals.
## Concurrency
Send expected version when approving/updating plans. On 409 refetch and present a comparison; never overwrite silently.
## AI failures
429 → show quota and reset; 503/timeout → offer rule-based fallback where safe; unsafe/unknown nutrition → explicit unavailable result, not fabricated output.
## Offline
Cache approved plans read-only; queue draft food logs locally with user confirmation and idempotency keys; reconcile duplicates and conflicts on reconnect.
