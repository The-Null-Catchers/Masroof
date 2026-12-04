# ADR 0006: Never convert between currencies; total per currency

* **Date:** 2026-12-04 (recorded retroactively; decided in the initial implementation, September 2026)
* **Status:** Accepted

## Context

Users in the region commonly hold ILS, JOD and USD at once. A single "net worth" figure would
need exchange rates, which change daily, depend on a source, and would make historical reports
change after the fact.

## Decision

* Each account, transaction, budget and goal has exactly one currency.
* Totals, analytics, budgets and reports are computed **per currency** and never summed across
  currencies. The dashboard shows the main currency and lists the others separately.
* Cross-currency transfers store both amounts (`amount` sent, `transfer_amount` received), so
  the rate is whatever the user actually got.

## Alternatives considered

* **Convert with a rates API:** a single headline number, but external dependency, stale or
  wrong rates, and reports that change over time.
* **User-entered fixed rates:** less dependency, still misleading.

## Consequences and risks

* Figures are always exact and auditable.
* There is no single combined net worth. Budgets only count expenses in their own currency.

## References

* `backend/app/Services/AnalyticsService.php`, `backend/app/Services/BudgetCalculator.php`
