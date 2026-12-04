# Masroof portfolio demo

A reproducible walkthrough of Masroof on **synthetic data only**. No bank is connected, no real
financial credentials are used, and every person, merchant and amount below is fictional.

There are two complementary demos:

| Demo | What it proves | How it runs |
|------|----------------|-------------|
| [A. Web walkthrough](#a-web-walkthrough-12-steps) | The twelve portfolio steps through the real web UI | Manually, or automatically with Playwright (`npm run e2e`) |
| [B. Arabic month (API + PDF)](#b-arabic-portfolio-month-api--pdf) | Balances, a retried transfer, receipt review, a budget breach and an Arabic PDF | PHPUnit (`PortfolioMonthTest`); CI uploads the PDF |

Recorded results for both are in [PORTFOLIO_EVIDENCE.md](PORTFOLIO_EVIDENCE.md).

## Prerequisites

Docker (or Podman) and Node.js 22 or later. PHP and PostgreSQL run in containers, so neither is
needed on the host. See [development.md](development.md) for the full toolchain.

## Start from a clean checkout

```bash
git clone https://github.com/The-Null-Catchers/Masroof.git && cd Masroof

# Services and the PHP image
docker compose -f compose.dev.yaml up -d                         # PostgreSQL, Redis, Mailpit
docker build --target dev -t masroof-php:dev -f docker/php/Dockerfile .

# API (terminal 1) and queue worker (terminal 2): exports and alerts run on the queue
cd backend && cp .env.example .env
../scripts/php composer install
../scripts/php php artisan key:generate
../scripts/php php artisan migrate:fresh --seed                 # synthetic demo user + admin
../scripts/php php artisan serve --host=127.0.0.1 --port=8000
../scripts/php php artisan queue:work                           # in a second terminal

# Web (terminal 3): a production build, as used for the screenshots
cd web && cp .env.example .env.local && npm ci
npm run build && MASROOF_COOKIE_SECURE=false npm start           # http://localhost:3000
```

`MASROOF_COOKIE_SECURE=false` lets the production build set its session cookie over plain HTTP on
localhost. Never use it behind a public URL.

### The synthetic data

`migrate:fresh --seed` creates one demo user (local seed only, never in production):

| | |
|--|--|
| Login | `demo@masroof.app` / `password1` |
| Person | Layla Haddad (fictional), Arabic locale, ILS, `Asia/Hebron` |
| Data | Three calendar months up to today: salary, freelance income, rent, bills, groceries, eating out, fuel, cross-currency transfers; ILS, USD and JOD accounts; five budgets, three goals, five recurring rules |

Merchants and accounts use fictional names (for example "Sunrise Market" and "Salary account").
The seed is **deterministic**: it uses its own seeded random engine, so the same date produces the
same amounts. Dates are relative to today, so the current month always has activity.
`DemoSeederTest` checks that two seeds match exactly, that balances reconcile, and that no real
brand names appear.

## A. Web walkthrough (12 steps)

The automated version registers a **new** synthetic account on every run, so it can be repeated
against the same database without touching the demo user:

```bash
cd web
npx playwright install chromium     # once
npm run e2e                         # walkthrough, responsive and isolation tests
```

To follow it by hand, open <http://localhost:3000> in English (use the language button at the top).

| # | Step | What to do | Expected result |
|--:|------|------------|-----------------|
| 1 | Create a synthetic account | Register with any `@example.test` address and password `password1`. Skip the onboarding questions, then add an account (Accounts → Add account, ILS) | An empty dashboard with no invented balances. Transactions shows "No transactions yet" |
| 2 | Add income | Transactions → Add transaction → **Income**, 4200, category Salary, merchant "Sample Employer" | The row appears with **+4,200.00** |
| 3 | Add an expense | Add transaction → **Expense**, 84.75, merchant "Sample Grocer" | The row shows **-84.75**. The account balance is 4,115.25 |
| 4 | Categorize | Choose category **Groceries** for the expense. Search "Grocer" | Category shown on the row. The search hides the salary |
| 5 | Monthly budget | Budgets → Create budget, "Groceries", 80, select Groceries | The card is created for the current month |
| 6 | Track usage | Look at the card | **Over budget**, "Over by 4.75", 105% (the API returns 105.9; progress is truncated, never rounded up) |
| 7 | Savings goal | Goals → New goal, "Emergency fund", 1000 → Add money 250 | Progress **25%** |
| 8 | Category analytics | Analytics | Income 4,200.00, expenses 84.75, Groceries 100% of spending |
| 9 | Monthly report | Analytics or the dashboard for "This month" | Income 4,200.00, expenses 84.75, savings 4,115.25 |
| 10 | Export | Reports → Transactions → CSV → Generate → Download | The CSV contains `Sample Grocer` and `-84.75` and matches the analytics totals |
| 11 | Arabic / English | Click **العربية**, then **English** | The layout mirrors to RTL with Arabic labels, then returns to LTR |
| 12 | Data isolation | Sign in as `demo@masroof.app` in another browser and note a transaction ID. Request `/api/backend/transactions/<id>` from the new account | **404**. The new account lists only its own two transactions |

Every step corresponds to an assertion in `web/e2e/walkthrough.spec.ts`.

### Screenshots

Captured from the demo user with `CAPTURE=1 npx playwright test screenshots` (production build,
1440×900). See [docs/images/portfolio](images/portfolio).

| Dashboard | Transactions | Budgets |
|---|---|---|
| ![Dashboard](images/portfolio/01-dashboard-en.png) | ![Transactions](images/portfolio/02-transactions-en.png) | ![Budgets](images/portfolio/03-budgets-en.png) |
| **Savings goals** | **Analytics** | **Arabic (RTL)** |
| ![Goals](images/portfolio/04-goals-en.png) | ![Analytics](images/portfolio/05-analytics-en.png) | ![Arabic dashboard](images/portfolio/06-dashboard-ar-rtl.png) |

## B. Arabic portfolio month (API + PDF)

This scenario uses a fresh test database and synthetic September 2026 transactions in ILS.

| Action | Bank | Wallet |
| --- | ---: | ---: |
| Deposit salary | 5,200.00 | 0.00 |
| Transfer 500.00 to the wallet | 4,700.00 | 500.00 |
| Resend the transfer with the same client ID | 4,700.00 | 500.00 |
| Review the receipt and confirm the corrected 84.75 expense | 4,700.00 | 415.25 |

The receipt upload uses the mock OCR provider. Its suggested amount of 24.40 leaves the balances
untouched until the user confirms the corrected amount. A second confirmation returns HTTP 409.
The 80.00 grocery budget is exceeded by 4.75. Monthly income is 5,200.00 and spending is 84.75.
The transfer counts toward neither total.

Run it from `backend/` (the PDF path is inside the container):

```sh
docker run --rm --network=host -v "$PWD":/var/www/backend -w /var/www/backend \
  -e MASROOF_PORTFOLIO_PDF=/var/www/backend/storage/app/masroof-demo-month-ar.pdf \
  masroof-php:dev php artisan test --filter PortfolioMonthTest
```

CI publishes the generated Arabic report as the `masroof-portfolio-demo` artifact.

## What the demo does not show

* **Real OCR:** both demos use the mock OCR provider. Tesseract recognition of a real Arabic
  receipt has not been measured (see the roadmap).
* **Mobile:** the Flutter app shares the API but was not part of this walkthrough.
* **Hosting:** everything runs locally. Nothing is deployed.
