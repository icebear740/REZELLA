# VISION AND POSITIONING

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

## Problem
Healthy plans often fail because they do not fit schedule, budget, food availability, preferences, cooking time and changing real life.
## Users
Gen Z adults seeking healthier eating, weight management or muscle gain, including users with dietary preferences and constraints. Do not market as clinical treatment.
## Jobs to be done
Build a realistic plan; understand nutrition; log actual food; understand deviations; make safe adjustments; return without shame.
## Differentiation
Life Context, Root-Cause Coaching, Friction Map, Explainable Adaptation, Recovery Mode and Plan Confidence are progressive product capabilities, not all MVP commitments.
## Outcomes
Activation, approved plans, weekly logging, safe adaptations, 4-week retention, user-reported plan fit; avoid optimizing prompt count as the primary success metric.
