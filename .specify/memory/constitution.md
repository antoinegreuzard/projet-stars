# Projet Stars Constitution

## Core Principles

### I. One rule, one place

A business rule lives in an action, an enum or a policy. The site and the API MUST go through the same code and refuse the same things. Controllers only read the request, call an action and choose the response.

### II. Review before publication

A profile becomes public only when an editor publishes it. Rights MUST be checked on the locked row, and every change MUST leave a history entry in the same transaction.

### III. Behaviour is tested

A change in behaviour MUST come with a test that fails without it. Line coverage MUST stay at 90 % or more. A failing test is fixed at its cause, never skipped.

### IV. Types all the way

PHPStan passes at level 9 without a baseline, and TypeScript without `any`. Data crosses layers as typed objects rather than arrays.

### V. As simple as the need

Laravel's own features come first. A new dependency, layer or abstraction MUST answer a need that exists today, and the plan states it.

## Constraints

- The API under `/api/v1` stays compatible. A breaking change needs a new version.
- Migrations keep existing data and can be rolled back.
- The interface works with a keyboard and on a 390 px screen.
- The public demo runs on a free server with 512 MB of memory and no permanent disk. Its visitors share the same accounts.

## Workflow

1. Larger features start with a specification, then a plan and tasks. Small fixes do not need one.
2. Each change goes through a pull request whose required checks pass.
3. `AGENTS.md` holds the day-to-day commands and conventions.

## Governance

This constitution takes precedence over plans and tasks. A pull request changes it on its own, explains why, and updates the version: major when a principle is removed or redefined, minor when one is added, patch for wording. A plan that departs from a principle justifies it in writing.

**Version**: 1.0.0 | **Ratified**: 2026-12-26 | **Last Amended**: 2026-12-26
