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

* **Decisions use exact integer amounts.** Threshold and status checks compare the rational values
  part / whole and threshold / 100 with a continued-fraction (Euclidean) comparator in
  App\Support\Percent::reached. It uses integer division and remainders rather than
  cross-multiplication, so intermediate values cannot overflow PHP_INT_MAX.
* **Displayed progress is truncated, never rounded up**:
  * the API returns one decimal. Percent::floor separates the integer quotient and remainder,
    then uses a bounded binary search (0–999 tenths) and the same rational comparator to truncate
    the fractional part. Only the final display value is converted to a float.
  * the web shows whole numbers with Math.floor (progressPercent), and reports use floor(),
    so 99.96% reads "99%".
* Exactly 100% of a budget still counts as exceeded, as before.
* part must be non-negative, whole must be positive, and threshold must be non-negative.
  Invalid inputs are rejected with InvalidArgumentException rather than silently producing a
  misleading percentage or threshold result.

## Implementation refinement — 2026-12-04

The initial implementation used cross-multiplication (part * 100 versus threshold * whole,
and part * 1000 for display). Review showed that these intermediate products can overflow
64-bit PHP integers even when each input is a valid integer amount. This refinement replaces
those products with continued-fraction comparison and quotient/remainder arithmetic. It does not
change the accepted product rule: thresholds remain exact and displayed progress remains
truncated. The refinement is covered by regression cases close to PHP_INT_MAX, including a
200% threshold whose cross-products exceed the integer range.

## Alternatives considered

* **Round half-up everywhere, compare rounded values:** the original behaviour. It produces the
  contradictions above.
* **Cross-multiplication:** straightforward for ordinary amounts, but can overflow when the
  operands approach the integer limit.
* **Reduce fractions before cross-multiplication:** lowers some intermediate values but does not
  guarantee that every valid comparison is safe.
* **More decimals:** narrows the window but never closes it.
* **Floats with an epsilon:** still floating point on money-derived values; see
  ADR 0002.

## Consequences and risks

* A budget or goal can never read as complete or exceeded while money remains, and alerts fire
  only when the amount is truly reached.
* Over-budget values truncate too (105.94% shows as 105%). The over-by amount is shown in money,
  so nothing is lost.
* Comparisons remain exact for values up to PHP_INT_MAX without multiplying money amounts.
* Notification thresholds already sent are unaffected. Only future evaluations change.

## References

* `backend/app/Support/Percent.php`, `backend/app/Services/BudgetCalculator.php`,
  `backend/app/Services/GoalService.php`, `backend/app/Reports/ReportBuilder.php`
* `web/src/lib/money.ts` (`progressPercent`)
* Tests: BudgetTest::test_thresholds_use_exact_amounts_not_rounded_percent,
  GoalTest::test_progress_percent_never_rounds_up_to_completion,
  FinancialRulesTest::test_budget_report_never_rounds_progress_up_to_one_hundred_percent,
  tests/Unit/PercentTest.php (including PHP_INT_MAX, 200% and invalid-input cases),
  web/src/lib/money.test.ts
