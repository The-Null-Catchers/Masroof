# ADR 0010: Playwright browser tests run against a live, seeded stack

* **Date:** 2026-12-04
* **Status:** Accepted

## Context

The web app had unit and component tests (Vitest), but nothing exercised the real UI against the
real API: the walkthrough, RTL switching, responsive layout or cross-user isolation in a browser.
These are the claims a portfolio reviewer checks first, and the screenshots needed a repeatable
source.

## Decision

* Add `@playwright/test` (dev dependency) with specs in `web/e2e/`, run with `npm run e2e`:
  * `walkthrough.spec.ts`: the twelve demo steps on a freshly registered synthetic account.
  * `responsive.spec.ts`: no horizontal overflow at 390px in Arabic and English, mobile
    navigation, and keyboard access.
  * `screenshots.spec.ts`: opt-in (`CAPTURE=1`), refreshes `docs/images/portfolio/`.
* The tests drive an **already running** stack (API, queue worker, seeded database and the web
  app at `E2E_BASE_URL`). They don't start servers, and they run against a production build,
  because the Next.js dev overlay intercepts clicks in the RTL bottom-left corner.
* They are **not added to CI yet**: CI has no job that runs the API, worker, database and web app
  together. Existing CI checks are unchanged.

## Alternatives considered

* **Mock the API in the browser (MSW):** fast and CI-friendly, but would not test the BFF,
  authorization or exports, which are the point.
* **A new full-stack CI job now:** the right next step, but larger than this change (service
  containers, PHP image build, seeding, artifact upload) and better reviewed on its own.
* **Cypress:** comparable, heavier, and no multi-context isolation testing out of the box.

## Consequences and risks

* The walkthrough is executable documentation that anyone can run locally.
* **Risk:** without CI, the specs can drift from the UI. Mitigation: they're typechecked and
  linted in CI with the rest of `web/`, and a full-stack CI job is on the roadmap.
* Logins are rate-limited (5 per minute per email and IP), so specs log in sparingly.

## References

* `web/playwright.config.ts`, `web/e2e/`, [PORTFOLIO_DEMO.md](../PORTFOLIO_DEMO.md)
