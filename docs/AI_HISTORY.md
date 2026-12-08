# AI-assisted development history

> This file is a concise, honest work log, not a verbatim export of the chat transcript. The original conversation should be exported from the AI tool and attached separately if the reviewer requires every prompt and response word for word. No API keys, passwords, or personal data belong in this document.

## Project choice and scope

**User task:** choose one of the programming test assignments and build a working prototype with a clear interface, adaptive behavior, persisted adaptation parameters, reset capability, tests, README, screenshots, and an explanation of AI usage.

**Decision:** implement assignment 2, “Фабрика опросников”, as QuizForge. The prototype uses Laravel 12, PHP, Blade, Bootstrap 5, and SQLite. A paid AI API is not required: questions are stored in a transparent local question bank.

## Design and implementation decisions

| User goal / request | AI-assisted work and resulting decision |
|---|---|
| Build a working quiz factory | Structured a Laravel application around quiz attempts, a question bank, routes, and Blade screens. |
| Adapt behavior to user answers | Implemented a difficulty profile starting at level 2 of 3. Three correct answers in a row raise difficulty; two incorrect answers in a row lower it. |
| Persist and explain adaptation | Stored difficulty, streak counters, and a bounded change log in SQLite. The dashboard displays the current level and reasons for changes. |
| Allow adaptation reset | Added a reset endpoint and dashboard action that restore level 2, clear streaks, and clear the log. |
| Avoid mandatory paid services | Used a local bank of 24 questions across history, science, technology, and culture. |
| Make the prototype reproducible | Added feature tests and GitHub Actions CI. |
| Support PHP 8.6 in the current environment | Investigated CI/runtime compatibility warnings and added an idempotent Composer pre-autoload script to apply compatibility changes to Laravel 12 after dependencies are installed. |
| Improve result feedback | Added a review that displays both the user's selected option and the correct option, and added a boundary test for adaptation streak counters. |

## Adaptation model

- Initial difficulty: **2/3**.
- Input signals: whether each submitted answer is correct or incorrect.
- Three consecutive correct answers: increase difficulty by one, up to 3.
- Two consecutive incorrect answers: decrease difficulty by one, down to 1.
- The streak that reaches its threshold is reset, including when the difficulty is already at its limit.
- Each actual level change records a timestamp, reason, previous level, and new level.
- Reset restores the initial profile and clears the change log.
- The active quiz keeps the difficulty and question set selected when it was created; changes affect later quizzes.

## Validation

The project has a GitHub Actions workflow running on PHP 8.6. CI runs Composer installation, database migrations, and PHPUnit feature tests. The CI result should be treated as the source of truth for the exact revision being reviewed.

## Limitations and human review

- The profile is shared by the local application instance; there is no user registration or per-account profile yet.
- Questions come from a curated local dataset, not live AI generation.
- The adaptation algorithm is deliberately simple and interpretable; it is a prototype, not a validated psychometric model.
- AI was used as a coding and documentation assistant. The developer remains responsible for reviewing the implementation, running the application, and verifying the submitted screenshots and final repository state.
