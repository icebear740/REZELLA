# LAUNCH AND OPERATIONS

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

## Prelaunch checklist
Legal/privacy review; nutrition data license; clinical safety review for relevant claims; account deletion/export; app store screenshots and metadata; subscription disclosures if enabled; accessibility; load/security tests; support email and incident playbook; monitoring and backup restore.
## Private beta
Use consenting testers and synthetic safety cases; measure activation, plan acceptance, log retention, substitution success, safety incidents, cost/user and user-perceived usefulness.
## Support workflows
Bug report with redacted request ID; plan correction; nutrition data dispute; account export/deletion; subscription restoration; safety incident escalation.
## Iteration
Weekly triage, monthly product review, explicit decision log updates and changelog with schema/API compatibility notes.
