# Glossary

Terms used in Masroof's code, API and documentation. Arabic UI labels are given where they
differ in meaning from a literal translation.

## Product and finance

| Term | Definition |
|------|------------|
| **Masroof (مصروف)** | "Spending" or "allowance" in Arabic. The product name. |
| **Account** | A place money is held: `cash`, `bank`, `credit_card`, `wallet` or `savings`. Has one currency, an opening balance and a maintained balance. |
| **Opening balance** | The account's balance before its first recorded transaction. |
| **Balance** | Opening balance plus the effects of all non-deleted transactions. Maintained incrementally and verified nightly. |
| **Transaction** | One `income`, `expense` or `transfer` entry with a positive amount, an account, a time (`occurred_at`) and, except for transfers, a category. |
| **Income** | Money entering an account from outside: salary, freelance work, refunds. |
| **Expense** | Money leaving an account to the outside world. The only type that counts toward budgets. |
| **Transfer** | Money moving between two of the user's own accounts. Never counted as income or expense. |
| **Cross-currency transfer** | A transfer between accounts with different currencies. Stores the amount sent (`amount`) and the amount received (`transfer_amount`). |
| **Category** | A label for income or expense (Groceries, Rent, Salary). May have one level of subcategories. Default categories carry a `default_key` so they translate. |
| **Fixed cost** | A category flagged `is_fixed` (rent, internet, bills). Excluded from spending projections because it's paid once per period. |
| **Merchant** | Optional free text naming the payee or payer. |
| **Tag** | A free-form label on transactions (`friends`, `subscription`), used for search. |
| **Refund** | Recorded as income in the Refunds category. Doesn't reduce category spending ([ADR 0007](adr/0007-refunds-recorded-as-income.md)). |
| **Reversal** | Deleting or editing a transaction, which undoes its exact balance effect. |
| **Budget** | A spending limit in one currency for a `weekly`, `monthly` or `custom` period, covering selected categories (and their subcategories) or all expenses. |
| **Alert threshold** | A percentage of a budget (default 50, 75, 90, 100) that triggers one notification per period when reached. |
| **Budget status** | `on_track` (no threshold reached), `warning` (a threshold reached) or `exceeded` (spent ≥ budget). |
| **Safe to spend (per day)** | Remaining budget divided by the days left in the period, rounded down. Zero once the budget is used. |
| **Expected spent** | How much of the budget a linear pace would have used by today. |
| **Projected spent** | Fixed costs so far plus variable spending extrapolated to the end of the period. |
| **Savings goal** | A target amount in one currency, optionally with a target date and linked account, funded by contributions and reduced by withdrawals. |
| **Contribution / withdrawal** | A goal entry that adds to or removes from a goal's saved amount. A withdrawal can't exceed what was saved. |
| **Monthly needed** | The remaining goal amount divided by the whole months until the target date, rounded **up**. |
| **Recurring rule** | A schedule (`daily`, `weekly`, `monthly`, `yearly` × interval) that generates transactions (`auto`) or sends reminders (`remind`). |
| **Occurrence** | One scheduled date of a recurring rule, always computed from the start date (a rule starting on the 31st falls on 28 February and returns to 31 March). |
| **Catch-up** | Generating every occurrence missed while the scheduler was down, each exactly once. |
| **Financial month** | The monthly period, starting on the user's `month_start_day` (1–28) at local midnight. |
| **Savings** | Income minus expenses for a period, in one currency. |
| **Savings rate** | Savings ÷ income × 100, one decimal. Undefined when income is zero. |
| **Insight** | A deterministic, rule-based observation (budget risk, spending change, large purchase, ...). Never AI ([ADR 0005](adr/0005-deterministic-insights.md)). |
| **Report / export** | A CSV, XLSX or PDF file generated in the background for one user, downloadable only by that user, and pruned after it expires. |
| **Receipt scan** | Photo → OCR → suggested merchant, total, date and category. The user must review and confirm before an expense is created. |
| **Synthetic data** | Fictional people, merchants and amounts used for demos and tests. Masroof never connects to real bank accounts. |

## Technical

| Term | Definition |
|------|------------|
| **Minor units** | The integer count of a currency's smallest unit (agorot, cents, fils). `24.40 ILS` is stored as `2440`, `1.250 JOD` as `1250` ([ADR 0002](adr/0002-money-as-integer-minor-units.md)). |
| **Exponent** | The number of decimal places in a currency: 2 for ILS, USD and EUR, 3 for JOD, KWD, BHD, OMR, TND and IQD. Configured in `config/masroof.php`. |
| **`*_minor` field** | The integer twin of a decimal-string amount in API responses (`amount: "24.40"`, `amount_minor: 2440`). |
| **Half-open period** | A time window `[start, end)` in UTC computed from the user's timezone, so an event at the next period's first local midnight belongs to the next period. |
| **Truncated percentage** | A progress value rounded down, never up, so 99.96% shows as 99.9 (API) or 99% (UI). Used for budgets and goals ([ADR 0008](adr/0008-exact-thresholds-and-truncated-progress.md)). |
| **Continued-fraction comparison** | An exact comparison of two rational numbers using integer quotients, remainders and reciprocal steps. It avoids cross-multiplication, so large money amounts can be compared without integer overflow ([ADR 0008](adr/0008-exact-thresholds-and-truncated-progress.md)). |
| **ULID** | Universally Unique Lexicographically Sortable Identifier. Used for all user-owned records, and can be generated by clients. |
| **Idempotent create** | Replaying a create with the same client ID returns the existing record instead of creating a duplicate ([ADR 0004](adr/0004-client-ulids-for-idempotent-creates.md)). |
| **BFF (backend-for-frontend)** | The Next.js server routes that hold the API token in an httpOnly cookie and proxy browser calls to `/api/v1` ([ADR 0003](adr/0003-web-backend-for-frontend.md)). |
| **Sanctum** | Laravel's API token package. Tokens expire (default 30 days) and can be rotated or revoked per device. |
| **Policy** | A Laravel class that checks record ownership. Another user's record answers 404, never 403. |
| **`TransactionService`** | The only write path for transactions. Applies balance effects under row locks in one database transaction. |
| **Balance verification** | `php artisan masroof:verify-balances [--fix]`: recomputes every balance from history and reports or repairs drift. Scheduled nightly. |
| **Delivery ledger** | `notification_deliveries`: records sent alerts so each threshold notifies once per period. |
| **Outbox** | The mobile app's queue of offline writes, replayed when online ([offline-sync.md](offline-sync.md)). |
| **Drift** | The SQLite persistence library used by the Flutter app (not to be confused with balance drift). |
| **Bidi isolate** | Unicode characters (U+2066 to U+2069) that wrap numbers so `₪ -24.40` doesn't reorder inside Arabic text. |
| **RTL / LTR** | Right-to-left (Arabic) and left-to-right (English) layout direction. |
| **Mock OCR** | `MASROOF_OCR_DRIVER=mock`: returns a fixed synthetic receipt, used in tests and demos. |
| **E2E** | End-to-end browser tests in `web/e2e/` (Playwright) against a running stack ([ADR 0010](adr/0010-browser-tests-against-a-live-stack.md)). |
| **ADR** | Architecture Decision Record. See [adr/README.md](adr/README.md). |
| **ILS, USD, JOD, EUR** | Israeli new shekel, US dollar, Jordanian dinar, euro. Masroof's primary currencies. |
