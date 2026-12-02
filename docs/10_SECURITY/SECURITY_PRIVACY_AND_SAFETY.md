# SECURITY PRIVACY AND SAFETY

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

## Threat model
Sensitive profile/health constraints, account takeover, IDOR, leaked API keys, prompt injection, nutrition misinformation, malicious uploads, payment spoofing, quota abuse and data exfiltration.
## Controls
TLS, server-side authz policies for every resource, secure password hashing, token rotation/revocation, encrypted secrets, encryption at rest for sensitive fields, least privilege DB/service roles, input/schema validation, rate limits, audit logs without health details, restricted admin access and incident response.
## Privacy
Clear consent and purpose disclosure for health-related information and AI processing; data minimization; user export/deletion; configurable retention; vendor DPAs and hosting-region review; avoid sending full histories unnecessarily. Review Indonesian PDP law and applicable health/privacy regulations with qualified counsel before launch.
## Safety
Allergy filtering is conservative, unknown ≠ safe, no diagnosis/treatment, no extreme diet recommendations, age-sensitive safeguards, clear limitations, and escalation guidance for complex conditions.
## Security release gate
Dependency scanning, secrets scanning, authorization tests, backup restore test, log redaction, privacy policy and breach playbook.
