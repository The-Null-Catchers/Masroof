# Portfolio evidence

Actual results from the `portfolio/masroof-completion` branch. Every number below comes from a
command or CI run that was completed. Nothing is estimated. Local results and pull-request CI
are listed separately and tied to their exact revisions.

## Revisions

| | Commit |
|--|--|
| Baseline (`main` before this work) | `d1928b5a3c4e2c0b7a9e2b2f0fcabbd54783b409` |
| Local portfolio verification and screenshots | `afb36c5` (local results below apply to this revision) |
| Overflow-safe percentage implementation | `9ad32d2ed02cc1ca2330de2ed5f0a9f345c35c9c` |

## Environment

| | |
|--|--|
| Host | Linux 7.2.15 x86_64, 8 CPUs, 15 GiB RAM |
| PHP | 8.5.13 in the `masroof-php:dev` image (`docker/php/Dockerfile`) |
| Laravel | 13.32.0 |
| PostgreSQL / Redis | 17.12 / 7.4.12 (`compose.dev.yaml`) |
| Node.js | 26.12.0 locally. **CI uses Node 22.** |
| Next.js | 16.4.6 |
| Playwright | 1.65.2, Chromium headless shell 159 |
| Flutter | not installed locally. Mobile checks run in CI only. |

## Results

### Pull request CI at `9ad32d2`

GitHub Actions [run #29](https://github.com/The-Null-Catchers/Masroof/actions/runs/47345478203)
completed successfully on commit `9ad32d2ed02cc1ca2330de2ed5f0a9f345c35c9c`.

| Required check | Result | Evidence |
|---------------|--------|----------|
| Detect changes | pass | `paths-filter` completed |
| Backend (Laravel) | pass | Pint, Larastan, PHPUnit, Arabic report and OpenAPI verification steps completed |
| Web (Next.js) | pass | Format, lint, typecheck, Vitest and production build completed |
| Docker images | pass | Compose validation and API/web image builds completed |
| Mobile (Flutter) | skipped | No mobile or branding files changed in this PR; no Flutter files were modified |

The workflow conclusion was `success`. The Mobile job was skipped by the workflow's
path filter, not because a test failed. This CI result is separate from the local portfolio
verification at `afb36c5`.

### Baseline at `d1928b5` (before any change)

| Check | Command | Result |
|-------|---------|--------|
| Backend format | `vendor/bin/pint --test` | pass |
| Backend static analysis | `vendor/bin/phpstan analyse --memory-limit=1G` | no errors |
| Backend tests | `php artisan test` | **166 passed** (955 assertions) |
| Web format / lint / types | `npm run format:check`, `lint`, `typecheck` | pass |
| Web unit tests | `npm test` | **17 passed** (6 files) |
| Web build | `npm run build` | pass |

### Final at `afb36c5`

| Check | Command | Result |
|-------|---------|--------|
| Backend format | `vendor/bin/pint --test` | pass (210 files) |
| Backend static analysis | `vendor/bin/phpstan analyse --memory-limit=1G` | no errors |
| Backend tests | `php artisan test` | **185 passed** (1,035 assertions), 40.3 s |
| Web format / lint / types | `npm run format:check`, `lint`, `typecheck` | pass |
| Web unit tests | `npm test` | **21 passed** (7 files) |
| Web production build | `npm run build` | pass |
| Clean seed | `php artisan migrate:fresh --seed` then `masroof:verify-balances` | "All balances are consistent." |
| Browser tests | `npm run e2e` against `npm start` (production build) | **4 passed**, 1 skipped (screenshot capture, opt-in), 1.5 min |
| Arabic month + PDF | `MASROOF_PORTFOLIO_PDF=… php artisan test --filter PortfolioMonthTest` | 1 passed (37 assertions). 61.6 KB PDF, one page, reads right to left with shaped Arabic: income 5,200.00, spending 84.75, grocery budget exceeded |

The backend suite also ran three consecutive times after the seeder fix, all with 184 or more
passing tests. Before the fix, `DemoSeederTest` failed in one of two full-suite runs (see below).

### Browser test detail

| Spec | What it asserts | Result |
|------|-----------------|--------|
| `walkthrough.spec.ts` | 12 demo steps on a newly registered synthetic account, the CSV contents, RTL/LTR switching, and that the demo user's transaction ID returns 404 and isn't listed | pass (26.1 s) |
| `responsive.spec.ts` (en) | 9 pages at 390×844 with no horizontal overflow; the bottom navigation and "More" sheet work | pass |
| `responsive.spec.ts` (ar) | the same in Arabic, `dir="rtl"` | pass |
| `responsive.spec.ts` (desktop) | sidebar navigation; keyboard Enter opens "Add transaction", Escape closes it | pass |

## Defects found and fixed

Each fix has a regression test that fails without it.

| Defect | How it was found | Evidence before the fix | Test |
|--------|------------------|-------------------------|------|
| Budget showed `exceeded` with 0.04 left; 79.96% sent the 80% alert | Code review of `BudgetCalculator` | New test: `Failed asserting that 100 is identical to 99.9` | `BudgetTest::test_thresholds_use_exact_amounts_not_rounded_percent` |
| Goal showed 100% before it was reached | Same review | Same failure | `GoalTest::test_progress_percent_never_rounds_up_to_completion` |
| Reports printed 99.96% as "100%" | Rendering the Arabic PDF | Test fails on the old `ReportBuilder` | `FinancialRulesTest::test_budget_report_never_rounds_progress_up_to_one_hundred_percent` |
| Web cards printed 99.9% as "100%" (`Math.round`) | Writing the demo doc | — | `web/src/lib/money.test.ts` (`progressPercent`) |
| BFF proxy reachable outside `/api/v1` with the user's token | Review, then reproduced with curl against the running stack | `/api/backend/me%2F..%2F..%2Fhealth` → 200 `{"status":"ok",…}`. Also `/up` and the `%5C` variant | `web/src/lib/api/forward.test.ts`. Re-probed live: all three → 404 |
| Percentage calculations could overflow near `PHP_INT_MAX` | Review of `Percent::floor` and `Percent::reached` | Direct multiplication could exceed the 64-bit integer range | `PercentTest` large-value, 200% threshold and invalid-input regression cases; Backend CI passed at `9ad32d2` |
| Demo seed not reproducible | New `DemoSeederTest` failed intermittently in the full suite | 1 of 2 full runs: totals differed between two seeds | `DemoSeederTest::test_demo_data_is_deterministic_and_reconciles`, three green full runs |
| Real company names in synthetic data | Audit of the seeder | "Bank of Palestine", "Paltel", "Jawwal", "IKEA", … | `DemoSeederTest::test_demo_data_uses_only_fictional_merchants` |
| "1 days left", "متبقٍ 10 يوم", "قبل 11 أشهر" | Screenshot review | — | `web/src/lib/i18n/i18n.test.ts` |

## Screenshots

Captured by `CAPTURE=1 npx playwright test screenshots` from the production build of `afb36c5`,
as the seeded synthetic user, at 1440×900. Reviewed for secrets and real data: none present.

| File | Screen |
|------|--------|
| [01-dashboard-en.png](images/portfolio/01-dashboard-en.png) | Dashboard (English) |
| [02-transactions-en.png](images/portfolio/02-transactions-en.png) | Transactions with search and filters |
| [03-budgets-en.png](images/portfolio/03-budgets-en.png) | Budget management |
| [04-goals-en.png](images/portfolio/04-goals-en.png) | Savings goals |
| [05-analytics-en.png](images/portfolio/05-analytics-en.png) | Analytics and insights |
| [06-dashboard-ar-rtl.png](images/portfolio/06-dashboard-ar-rtl.png) | Dashboard in Arabic (RTL) |

## Not verified

* **Mobile (Flutter):** not run locally (no Flutter SDK). No mobile code changed.
* **Real OCR on photographed receipts:** the measurement below uses rendered synthetic receipts, not phone photos of paper.
* **Mobile (Flutter):** the PR CI job was skipped because no mobile files changed; Flutter was not run locally.
* **Deployment, performance and load:** not measured. No production-readiness claim is made.
* **Reproduction by another person** on a different machine.

## Real Arabic receipt OCR — 2026-12-17

`backend/tests/Feature/RealOcrMeasurementTest.php` runs the production `TesseractOcrProvider` (Tesseract with `ara+eng`, page segmentation mode 4) and `ReceiptParser` on three synthetic receipts in `backend/tests/Fixtures/receipts/`. All three show the same invented merchant, date (2026-11-14), currency (shekel) and total (87.50). `generate.cjs` renders them with Chromium and the Noto Naskh Arabic font. The `Arabic receipt OCR measurement` CI job runs the test in the API image's dev stage and uploads `masroof-ocr-measurement` (the JSON report and the three images). The parser falls back to USD, so an unread currency counts as a mismatch rather than matching by accident.

Local run with Tesseract 5.5.5 from the Alpine image:

| Receipt | Merchant | Date | Currency | Total | Review notice |
| --- | --- | --- | --- | --- | --- |
| Clean scan, Western digits | match | match | match | match (87.50) | no |
| Clean scan, Arabic-Indic digits | match | missing | match | missing | yes |
| Photo-like (rotated, blurred, lower contrast), Western digits | match | match | match | match (87.50) | no |

Tesseract's Arabic model reads Arabic letters well on these images but misreads Arabic-Indic digits: ٨٧٫٥٠ came back as `AV,0` and the date as `1/11/7077`.

**Defect found and fixed.** Before this change the parser returned a total of **80.00** for the Arabic-Indic receipt. The total line's amount was unreadable, so it fell back to the largest number elsewhere on the receipt (`80` from a garbled item line). The review dialog showed its partial notice only because the date was missing, with a wrong amount pre-filled. The parser now leaves the total empty when the receipt has a total line whose amount cannot be read, and reads the amount from the next line when "TOTAL" stands alone. Receipts without any total line keep the largest-amount fallback. Unit tests cover all three cases.

Limits: rendered images are cleaner than phone photos of thermal paper. The measurement does not use the mobile camera path, and three images are a regression check, not an accuracy estimate.

