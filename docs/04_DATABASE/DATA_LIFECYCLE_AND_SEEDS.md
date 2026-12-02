# DATA LIFECYCLE AND SEEDS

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

## Seeds
Only static controlled vocabularies, safe demo users in nonproduction, and licensed food data. Seeders must be idempotent; never truncate production user tables.
## Historical truth
Plan versions and nutrition snapshots remain stable; new food source revision affects future proposals, not past records. Food log edits create audit trails.
## Deletion/export
Implement authenticated export and account deletion workflow with documented retention exceptions. Define retention periods before launch; encrypted backups have lifecycle expiration.
## Data quality
Track missing nutrients, uncertain servings, unknown allergens, source license and freshness. Fail closed on hard safety constraints.
