# NUTRITION RULE ENGINE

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

## Rule priority
1. Explicit allergens and health safety constraints. 2. Dietary hard rules. 3. Data completeness. 4. Nutritional feasibility. 5. Preferences/budget/schedule. A low-priority preference never overrides a hard rule.
## Plan generation
Validate age/eligibility and assessment → compute estimates with documented methodology → retrieve catalog candidates → filter allergens/restrictions → optimize nutrition, price, prep and variety → validate full week → show rationale, source and uncertainty → user approves.
## Unknowns
Unverified ingredient list, cross-contact status or allergens => `UNKNOWN`; do not label safe. Escalate to user checking packaging or qualified clinician for medical restrictions. No automated clinical diets for complex conditions without appropriate expert oversight.
## Quantities
Normalize all nutrient data per 100g and portion conversion. Avoid unsafe precision; track provenance and rounding. Food recommendations are general wellness guidance, not medical prescriptions.
## Testing
Include peanut allergy, mixed-ingredient meals, vegan hidden ingredients, missing sodium, inconsistent serving units, impossible budgets, and nutrition gaps.
