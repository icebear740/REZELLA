# ENVIRONMENT AND CONFIGURATION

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

## Server env template (names only; never commit values)
`APP_ENV`, `APP_KEY`, `APP_URL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `MYSQL_ATTR_SSL_CA`, `REDIS_URL`, `QUEUE_CONNECTION`, `AI_PROVIDER`, `AI_MODEL`, `AI_API_KEY`, `AI_MAX_DAILY_COST`, `STORAGE_BUCKET`, `STORAGE_REGION`, `STORAGE_ACCESS_KEY`, `STORAGE_SECRET_KEY`, `SENTRY_DSN`, `NOTIFICATION_PROVIDER`.

### Laravel MySQL `.env.example` snippet (non-secret defaults)
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rezella
DB_USERNAME=rezella_app
DB_PASSWORD=
```
Use separate least-privilege runtime and migration credentials in staging/production, and require TLS (`MYSQL_ATTR_SSL_CA`) for managed MySQL connections.
## Mobile public config
`EXPO_PUBLIC_API_BASE_URL`, build environment, non-secret analytics flags. Never expose AI keys, DB credentials or billing webhook secrets.
## Config rules
Validate required vars on boot; per-env budgets; secrets manager; rotate compromised keys; documented feature flags and kill switches.
