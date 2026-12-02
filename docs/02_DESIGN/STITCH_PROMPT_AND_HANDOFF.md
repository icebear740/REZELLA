# STITCH PROMPT AND HANDOFF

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

## Master prompt
Design a connected high-fidelity mobile app named REZELLA: premium warm wellness aesthetic with cream backgrounds, muted sage green, natural food photography, soft rounded cards and restrained shadows. A Gen Z AI nutrition coach, not a generic chatbot or clinical tracker. Supportive microcopy: “Your life isn't perfect. Your plan shouldn't have to be.” Five tabs: Home, Plan, Log, Progress, You. Generate the full screen inventory from UX_FLOWS_AND_SCREENS.md with consistent tokens and component states. Prioritize assessment → seven-day plan → food log → planned/actual → safe adaptation; Plus is about deeper intelligence, not only more prompts. Include loading, error, quota, empty and confirmation states. Do not invent medical claims or guaranteed health outcomes.
## Handoff
Export design tokens, components, icon usage, typography scale, screen assets, interaction states, navigation links and accessibility notes. Review every generated screen against PRD before implementation.
