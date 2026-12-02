# REZELLA

### Health that fits your life.

**REZELLA** is an AI-powered healthy lifestyle and nutrition platform designed to help Gen Z build sustainable, healthier habits through personalized meal planning, food tracking, nutrition insights, and adaptive AI coaching.

Unlike traditional diet applications that focus on strict routines and perfect consistency, REZELLA embraces real life. It learns from users' actual food choices, personal goals, preferences, dietary restrictions, and daily activities to provide practical recommendations that evolve with them.

---

## Overview

Building a healthy lifestyle shouldn't mean following a perfect plan every single day.

REZELLA aims to bridge the gap between planned nutrition and real-world habits. By combining structured nutrition logic with AI-powered coaching, the platform helps users understand their habits, make better decisions, and adapt their plans as life changes.

**Our philosophy:**

> Your life isn't perfect. Your plan shouldn't have to be.

## Key Features

- **Personalized Meal Planning** — Meal plans tailored to individual goals, nutritional needs, preferences, and dietary restrictions.
- **AI Nutrition Coach** — An intelligent coaching experience that provides contextual guidance and practical recommendations.
- **Food Tracking** — Record daily meals and compare actual food consumption with planned meals.
- **Adaptive Planning** — Adjust recommendations based on real eating habits, progress, and changing circumstances.
- **Nutrition Insights** — Understand nutritional intake and track important indicators such as calories, protein, fiber, and other nutrients.
- **Progress Tracking** — Monitor lifestyle improvements and understand patterns over time.
- **Dietary Restrictions** — Consider allergies, food restrictions, and personal dietary preferences when generating plans.

## What Makes REZELLA Different?

Traditional diet applications often expect users to adapt their lives to a fixed plan.

REZELLA takes a different approach.

It focuses on the relationship between **planned behavior and actual behavior**:

1. Understand the user's goals and lifestyle.
2. Generate a personalized nutrition plan.
3. Track what the user actually eats.
4. Identify differences between the plan and real-life habits.
5. Learn from those patterns.
6. Adapt recommendations to make healthy habits more sustainable.

The goal isn't perfection. It's continuous improvement.

## Technology Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13 |
| API | Laravel REST API |
| Web Frontend | React + TypeScript |
| Build Tool | Vite |
| Styling | Tailwind CSS |
| Database | MySQL (8.0+ / 8.4 LTS) |
| Database | MySQL |
| Database Management | DBeaver |
| AI Integration | Configurable AI Provider |
| Mobile (Future) | React Native + Expo |

## System Architecture

REZELLA follows a centralized backend architecture designed to support multiple client applications.

```text
                 REZELLA PLATFORM
                        |
          +-------------+-------------+
          |                           |
     Public Website              Web Application
          |                           |
          +-------------+-------------+
                        |
                 Laravel REST API
                        |
          +-------------+-------------+
          |             |             |
       Database      AI Gateway    Rule Engine
        MySQL            |             |
        MySQL        AI Gateway    Rule Engine
                        |             |
                   AI Provider   Nutrition Logic
                        |
                 Shared User Data
                        |
              Future Mobile Application
                  React Native
```

The web application and future mobile application will share the same backend, API, authentication system, and MySQL database.

## Project Structure

The project is organized as a monorepo:

```text
rezella/
├── AGENTS.md
├── README.md
│
├── docs/
│   ├── 00_START_HERE/
│   ├── 01_PRODUCT/
│   ├── 02_UX_UI/
│   ├── 03_ARCHITECTURE/
│   ├── 04_DATABASE/
│   ├── 05_BACKEND/
│   ├── 06_AI_NUTRITION/
│   ├── 07_FRONTEND/
│   ├── 08_SECURITY/
│   ├── 09_MONETIZATION/
│   └── ...
│
├── apps/
│   ├── web/
│   └── mobile/          # Planned for a later phase
│
├── backend/
│
├── packages/
│   └── shared/
│
└── infra/
```

## Development Roadmap

REZELLA is being developed incrementally, with the web platform as the first release target.

- [ ] **Phase 1 — Foundation**
  - Development environment and repository setup
  - Laravel backend initialization
  - MySQL database configuration
  - Authentication and API foundation

- [ ] **Phase 2 — Web Platform**
  - Public landing page
  - Responsive web application
  - Core UI components and design system

- [ ] **Phase 3 — Core Features**
  - User onboarding and assessment
  - Personalized meal planner
  - Food logging
  - Nutrition insights
  - Progress tracking
  - AI nutrition coach

- [ ] **Phase 4 — AI & Monetization**
  - AI Gateway and usage management
  - Free and Plus subscription tiers
  - AI quota and cost monitoring
  - Premium features

- [ ] **Phase 5 — Web Release**
  - Testing and optimization
  - Security review
  - Production deployment

- [ ] **Phase 6 — Mobile Application**
  - React Native + Expo
  - Integration with the existing REST API
  - Mobile-specific experience

*Roadmap items represent development targets and do not necessarily indicate completed functionality.*

## Development Principles

REZELLA is built around several core principles:

- **Realistic over Perfect** — Healthy habits should fit real life.
- **Personalization over Generic Advice** — Recommendations should reflect individual needs.
- **Adaptation over Restriction** — Plans should evolve with users.
- **Structured Logic + AI** — AI enhances the experience while deterministic systems handle critical nutrition rules and validations.
- **Privacy & Security First** — Personal information and user data must be handled responsibly.
- **Sustainable Habits** — Focus on long-term improvements rather than short-term results.

## Getting Started

Development setup instructions and project-specific guidelines are maintained in the `docs/` directory.

Before contributing or starting development, review:

1. `AGENTS.md` — Development rules and AI coding agent instructions.
2. `docs/00_START_HERE/` — Project setup and development guide.
3. `docs/01_PRODUCT/` — Product requirements and scope.
4. `docs/03_ARCHITECTURE/` — System architecture and technical decisions.

Detailed installation and environment configuration instructions will be maintained in the development documentation.

## AI-Assisted Development

REZELLA uses **OpenAI Codex** as an AI-assisted development tool.

The project maintains `AGENTS.md` and structured technical documentation to ensure consistent implementation, architecture decisions, coding standards, and development workflows.

AI-generated code must follow the project's established requirements and must not independently change locked product or architecture decisions.

## Project Status

<sub>Early-stage development · Web-first approach · Mobile application planned</sub>

REZELLA is an evolving project. Features, architecture, and implementation details may change as development progresses.

---

<p align="center">
  <strong>REZELLA</strong><br/>
  Health that fits your life.
</p>
