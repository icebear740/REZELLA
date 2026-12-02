# UX FLOWS AND SCREENS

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

## Navigation
Splash → session check → Welcome/Auth → Home; planner CTA → assessment gate → This Is You → personalization → plan preview → approve → daily plan. Main tabs: Home, Plan, Log, Progress, You. AI Coach is contextual.
## Screens by domain
Entry: Splash, Welcome, Why REZELLA, Sign up, Login, Forgot Password.
Assessment: Goal, Age, Height, Weight, Target Weight, Activity, Routine, Cooking Time, Preferences, Restrictions, Allergies, Health Considerations, Budget, This Is You, Edit, Confirmation.
Planner: Building, Ready, Preview, Explanation, Approval, Daily, Weekly, Meal Detail, Change Reason, Alternatives, Adjustment Review, History.
Daily: Dashboard, Today Focus, Next Meal, Food Search, Food Detail, Portion, Custom Food, Log Confirmation, Day Balance, AI Insight.
Coach: Coach Home, Explain Plan, Food Advice, Suggestion, Quota Exhausted.
Progress: Overview, Weight Trend, Nutrition, Consistency, Reflection.
Lifecycle: Welcome Back, Reassessment, Settings, Privacy/Data.
Plus (post-MVP): Discovery, Feature Preview, Pricing, Purchase Confirmation, Activation, Weekly/Monthly Review, Recovery, Adaptive Difficulty.
## Transitions
Plan preview must not change active plan; confirmation triggers new version. Logging actual food does not change planned meals. Paywall must have dismiss action. No automatic reassessment on inactivity.
