# ADR 0002: Store money as integer minor units

* **Date:** 2026-12-04 (recorded retroactively; decided in the initial implementation, September 2026)
* **Status:** Accepted

## Context

Masroof handles ILS, USD and EUR (2 decimals) and JOD, KWD, BHD, OMR, TND and IQD (3 decimals).
Binary floating point cannot represent most decimal amounts exactly (`0.1 + 0.2 ≠ 0.3`), so totals
drift, and balances maintained incrementally would stop matching their history.

## Decision

* Persist every amount as a signed `bigint` count of **minor units** for the record's currency,
  using the exponent in `config/masroof.php` (`'JOD' => 3`, `'ILS' => 2`, ...).
* At the API boundary, accept **decimal strings** (`"24.40"`, with Arabic-Indic digits
  normalized) and return both a decimal string and a `*_minor` integer.
* Convert only with `App\Support\Money` (string and integer operations, no floats). Reject more
  fractional digits than the currency allows instead of rounding them.
* Clients (web `lib/money.ts`, mobile `lib/core/money/`) follow the same rules.

## Alternatives considered

* **Floats (`double precision`):** simple but inexact. Rejected.
* **PostgreSQL `numeric` with PHP strings or bcmath:** exact, but every arithmetic site needs
  bcmath, and JSON clients still need a string convention. Integers make sums and comparisons
  native and fast.
* **A money library (brick/money, moneyphp):** exact, but adds a dependency for what a
  100-line helper does here.

## Consequences and risks

* Sums, differences and comparisons are exact integer operations. Ratios used for display or
  projections (percentages, averages, goal pace) are derived values and never stored; see
  [ADR 0008](0008-exact-thresholds-and-truncated-progress.md).
* PHP integers are 64-bit. The per-entry limit (`max_amount`, 1,000,000,000 major units) keeps
  sums far from overflow.
* Every new amount field needs a `*_minor` twin in API resources.

## References

* `backend/app/Support/Money.php`, `backend/tests/Unit/MoneyTest.php`
* `web/src/lib/money.ts`, `mobile/lib/core/money/`
