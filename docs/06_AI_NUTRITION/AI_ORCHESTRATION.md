# AI ORCHESTRATION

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

## Responsibilities
Intent router chooses deterministic flow or AI; Context Builder fetches minimal authorized user facts; nutrition lookup supplies sourced facts; AI produces structured proposals/explanations; validator rejects unsafe or malformed outputs; application service commits only after required approval.
```mermaid
flowchart TD
 A[User action] --> B[Auth and entitlement]
 B --> C{AI needed?}
 C -->|No| D[Rules and catalog]
 C -->|Yes| E[Quota reservation]
 E --> F[Minimal context]
 F --> G[LLM provider adapter]
 G --> H[Schema parser]
 D --> I[Safety validator]
 H --> I
 I -->|Reject| J[Safe fallback / clarification]
 I -->|Valid| K{Material plan change?}
 K -->|Yes| L[User approval]
 K -->|No| M[Response]
 L --> N[Transactional version write]
```
## Model strategy
Model selection is configurable; earlier GPT-5.6 Luna is a candidate, not a guarantee of availability/pricing. Verify vendor docs before implementation. Never put API keys in mobile binaries.
## Guardrails
No diagnosis, treatment claims, calorie values invented by LLM, bypass of allergy rules, direct DB write, or hidden profile edits. Redact/minimize health context. Store prompt template version, request IDs and safe traces; protect against prompt injection from external nutrition content.
## Evaluation
Golden tests for substitutions, allergy blocks, unknown data, user goal changes, refusal, structured output failures, and response quality. Track cost, latency, safe-fallback rate and hallucination incidents.
