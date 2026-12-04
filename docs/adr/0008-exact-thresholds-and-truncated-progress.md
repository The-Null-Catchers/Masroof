# ADR 0008: Compare thresholds exactly and truncate progress percentages

* **Date:** 2026-12-04
* **Status:** Accepted

## Context

Budget progress was computed as `round(spent * 100 / amount, 1)`. The 50/75/90/100% alert
thresholds and the `exceeded` status were then compared against that rounded value. With a
100.00 budget and 99.96 spent, the percentage became 100.0, so the budget showed as
**exceeded with 0.04 left**. 79.96% likewise sent the 80% alert. Goal progress rounded 99.96%
up to 100% before the goal was reached. The web UI (`Math.round`) and exported reports
(`round()`) repeated the problem at whole-number precision.

## Decision

* **Decisions use integers.** Threshold and status checks compare minor units:
  `spent × 100 ≥ threshold × amount` (`App\Support\Percent::reached`).
* **Displayed progress is truncated, never rounded up**:
  * the API returns one decimal: `intdiv(part × 1000, whole) / 10` (`Percent::floor`), so 99.96%
    is 99.9.
  * the web shows whole numbers with `Math.floor` (`progressPercent`), and reports use
    `floor()`, so 99.96% reads "99%".
* Exactly 100% of a budget still counts as `exceeded`, as before.

## Alternatives considered

* **Round half-up everywhere, compare rounded values:** the original behaviour. It produces the
  contradictions above.
* **More decimals:** narrows the window but never closes it.
* **Floats with an epsilon:** still floating point on money-derived values; see
  [ADR 0002](0002-money-as-integer-minor-units.md).

## Consequences and risks

* A budget or goal can never read as complete or exceeded while money remains, and alerts fire
  only when the amount is truly reached.
* Over-budget values truncate too (105.94% shows as 105%). The over-by amount is shown in money,
  so nothing is lost.
* Notification thresholds already sent are unaffected. Only future evaluations change.

## References

* `backend/app/Support/Percent.php`, `backend/app/Services/BudgetCalculator.php`,
  `backend/app/Services/GoalService.php`, `backend/app/Reports/ReportBuilder.php`
* `web/src/lib/money.ts` (`progressPercent`)
* Tests: `BudgetTest::test_thresholds_use_exact_amounts_not_rounded_percent`,
  `GoalTest::test_progress_percent_never_rounds_up_to_completion`,
  `FinancialRulesTest::test_budget_report_never_rounds_progress_up_to_one_hundred_percent`,
  `tests/Unit/PercentTest.php`, `web/src/lib/money.test.ts`
