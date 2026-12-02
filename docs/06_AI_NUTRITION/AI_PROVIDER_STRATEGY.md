# AI Provider Strategy — v1.1

## Decision
Use a **provider-agnostic, pay-as-you-go LLM integration** behind Laravel. The model/provider is **NOT locked**; prior model names and quoted prices must not be treated as verified commitments. Select at implementation time after comparing official pricing, rate limits, data retention, privacy terms, Indonesian-language performance, reliability and structured-output support.

## Adapter interface
`AIProvider.generate(request: AIRequest): AIResult` with request ID, model, system policy, sanitized user context, max input/output tokens, timeout, structured schema; result contains provider request ID, model, token usage, status, structured output and latency. Implement provider-specific adapters and a fake adapter for tests.

## Cost control
Cost ≈ input_tokens × input_rate + output_tokens × output_rate, with rates expressed per token. Provider rates vary by model and may change. Planner jobs, coaching, retries and reviews all contribute. Define token ceilings, context trimming, daily/monthly budgets, concurrency limits, caching of non-sensitive reference facts, and fallback to deterministic features.

## Data protection
Send minimum necessary context; never include secrets, raw identity documents, or unrelated health history. Document retention/training settings and cross-border transfers before production. Protect against prompt injection from user-supplied text and external food data.

## Model selection gate
Benchmark ≥100 representative Indonesian nutrition/coaching tasks and adversarial allergy cases; verify structured output and cost. Select a primary and fallback provider only after passing safety, quality and unit economics gates.
