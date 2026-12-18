# Masroof portfolio roadmap

Baseline reviewed on November 17, 2026. Repository roadmap published on November 18, 2026.

This roadmap applies to this repository and follows the shared Null Catchers portfolio plan. Verify the documented state against the current code and runs before starting work.

**Estimated initial demo effort** 20–35 hours for a developer familiar with the project. The estimate excludes external reviews, store accounts, target environment setup, and later milestones.

## Project priorities

**Documented state** The app supports accounts, currencies, transfers, budgets, Arabic reports, receipt OCR, notifications, and mobile offline use.

**P0 — Demo** Turn the tested synthetic month into a recordable Arabic web and mobile walkthrough and measure OCR on an Arabic receipt.

**P1 — Validation and depth** Expand balance and decimal precision invariants across currencies. Test resending a transfer after connection loss, recurring transactions after restart, and clear currency totals.

**P2 — Later** Consider previewable CSV imports with column mappings and duplicate detection. Defer bank integrations until a supported connection and user need exist.

**Acceptance criteria** Balances reconcile, retries create one transfer, the Arabic PDF reads right-to-left, and bad OCR requires review before an expense is saved.

**Demo scenario** Salary → budget → Arabic receipt → budget alert → monthly report. [README](https://github.com/The-Null-Catchers/Masroof/blob/main/README.md), [Offline Sync](https://github.com/The-Null-Catchers/Masroof/blob/main/docs/offline-sync.md).

## Next milestones

[PR #5](https://github.com/The-Null-Catchers/Masroof/pull/5) verified a salary, a retried transfer, receipt review, and a budget breach, then generated an Arabic PDF. The test used simulated OCR. [Reproduction steps](docs/PORTFOLIO_DEMO.md#b-arabic-portfolio-month-api--pdf).

1. [x] Prepare two images of a synthetic Arabic receipt with known date, currency, and amount. Record the actual OCR output per field and verify the UI requests review of missing or mismatched values. *(Three synthetic receipts measured with real Tesseract in [PR #13](https://github.com/The-Null-Catchers/Masroof/pull/13); per-field results are in [portfolio evidence](docs/PORTFOLIO_EVIDENCE.md#real-arabic-receipt-ocr--2026-12-17), and CI uploads them as `masroof-ocr-measurement`. Arabic-Indic digits lose the date and total; `receipt-review.test.tsx` renders that real result in Arabic and checks that the review notice appears and the amount is left empty. Not yet tested: phone photos of paper receipts.)*
2. [ ] Repeat the monthly journey on web and mobile with the same test account. Reconcile both balances, the category budget, and the PDF total. Verify a retried transfer appears once.
3. [ ] Save an Arabic recording and report tied to the SHA. Identify where OCR was real or simulated and document the report’s direction and number-format checks.

## Status update — December 4, 2026

The `portfolio/masroof-completion` branch verified the following. Commits and results are in
[PORTFOLIO_EVIDENCE.md](docs/PORTFOLIO_EVIDENCE.md).

* **Web walkthrough:** twelve steps on a fresh synthetic account (income, expense, category,
  budget breach, goal, analytics, CSV export, Arabic and English, cross-user 404), automated with
  Playwright against a production build. See [PORTFOLIO_DEMO.md](docs/PORTFOLIO_DEMO.md).
* **Calculation fixes:** budget thresholds and goal progress no longer round up to "exceeded" or
  "100%" while money remains (API, web and reports).
  [ADR 0008](docs/adr/0008-exact-thresholds-and-truncated-progress.md).
* **Security fix:** the web proxy could be steered outside `/api/v1` with encoded slashes.
  [ADR 0009](docs/adr/0009-allowlist-bff-path-segments.md).
* **Demo data:** now reproducible (private random engine) and free of real company names.
* **Documentation:** [case study](docs/CASE_STUDY.md) with calculation rules,
  [glossary](docs/GLOSSARY.md), [ADRs](docs/adr/README.md), and six real screenshots.

Still open: milestones 1–3 below (real Arabic OCR measurement, the mobile repeat, an Arabic
recording), browser tests in CI, and licensing.

## Portfolio acceptance checklist

- [ ] Another person can reproduce the primary workflow from a clean checkout using the README and test credentials or fixtures. *(Verified by the author from a fresh database. Not yet repeated by another person on another machine.)*
- [x] The demo tells one complete story with a defined user, problem, and saved result. ([PORTFOLIO_DEMO.md](docs/PORTFOLIO_DEMO.md))
- [x] Tests cover the main flow, an important failure, and access boundaries when multiple accounts are involved. (`web/e2e/walkthrough.spec.ts`, `PortfolioMonthTest`, `DemoSeederTest`, per-resource 404 tests)
- [x] Demo data is labeled synthetic and reproducible. Review screenshots and recordings for secrets and customer data. (`DemoSeederTest`; screenshots reviewed)
- [ ] Include four to six real screenshots where appropriate, a 60–120 second recording, and working links. Identify the revision used for capture. *(Six screenshots done, with the revision in the evidence file. Recording still to do.)*
- [x] The README describes implemented capabilities, setup, architecture, limits, tests, and the demo.
- [x] A short case study explains two engineering decisions, a considered alternative, and how the system handles an actual failure. ([CASE_STUDY.md](docs/CASE_STUDY.md))
- [ ] Release evidence records the commit SHA, CI, prerequisites, and limits. Performance data includes workload, hardware, and method. *(Local results and SHAs recorded. Pull request CI and performance data still to add.)*
- [ ] Licensing and contributor attribution are settled before distribution. Choose the license for each repository individually.

A hosted demo is optional. Code execution, server administration, and secret management can be demonstrated through a recording and a reproducible isolated environment. Keep public demo access scoped to the activities it needs.

## Implementation and follow-up

- Break P0 into tasks with expected behavior, acceptance criteria, and a suitable test.
- Verify existing functionality first. Update this plan when evidence tied to a commit or PR closes a milestone.
- Record the fixture source, the revision used for evidence, and the tested limits.
- Review the final diff and verify required checks for its exact SHA before merging. Follow branch protection.
- For documentation-only changes with no applicable workflow, verify content and links and record the checks actually performed.
- Tie performance, security, and readiness claims to supporting evidence.
