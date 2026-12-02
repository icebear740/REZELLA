# AI Quota & Entitlement API — v1.1

All endpoints below are proposed under `/api/v1`, authenticated except provider webhook endpoint.

## GET /ai/usage
Response 200:
```json
{"feature":"ai_coach","plan":"free","used":2,"limit":5,"remaining":3,"reset_at":"2026-10-17T00:00:00+07:00"}
```

## GET /entitlements
Response 200: `{"plan":"free","features":{"ai_coach":true,"root_cause_coaching":false},"quotas":{"ai_coach_daily":5}}`

## POST /ai/chat
Headers: `Idempotency-Key: <uuid>`; body: `{"message":"Explain my dinner plan","conversation_id":null}`. Response 200 includes `request_id`, `answer`, `usage`, `remaining`. Server validates length, authorization, quota, spend and safety.

## Error codes
- 401 `UNAUTHENTICATED`
- 403 `FEATURE_NOT_ENTITLED`
- 409 `REQUEST_IN_PROGRESS` (duplicate pending key)
- 422 `INVALID_REQUEST`
- 429 `AI_QUOTA_EXHAUSTED` or `RATE_LIMITED`
- 503 `AI_PROVIDER_UNAVAILABLE` or `AI_BUDGET_UNAVAILABLE`

## Concurrency
Reserve quota in a database transaction using row locks or atomic conditional update. One idempotency key maps to one billable logical request. Handle retries and timeouts safely. Never reveal provider secrets or internal prompts in responses.
