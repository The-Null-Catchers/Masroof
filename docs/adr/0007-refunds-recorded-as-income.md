# ADR 0007: Refunds are recorded as income in the Refunds category

* **Date:** 2026-12-04 (records existing behaviour, now pinned by tests)
* **Status:** Accepted

## Context

The portfolio brief asks how refunds and reversals behave. The codebase has no refund
transaction type: the default categories include an **income** category `refunds`, and deleting
or editing a transaction reverses its balance effect. This had never been written down or tested
as a rule.

## Decision

Keep the current model and document it:

* **A refund** is an `income` transaction, usually in the Refunds category. It raises the
  account balance and counts as income. It does **not** reduce the original category's spending
  or budget usage.
* **A reversal** (a wrong entry, a cancelled purchase that never settled) is deleting or editing
  the original transaction. `TransactionService` reverses the exact balance effect in the same
  database transaction, and budgets and analytics recompute from the remaining history.

`FinancialRulesTest::test_refunds_are_income_and_deleting_an_expense_reverses_it` pins both.

## Alternatives considered

* **Negative expenses:** a refund would offset category spending directly, but every
  aggregate, the `CHECK (amount > 0)` constraints, and every client's sign handling would change.
* **A `refund` type linked to the original expense:** the most accurate (spending nets out in
  its category and month), but it needs a schema change, mobile sync support and UI. It's a good
  follow-up if users need net category spending.

## Consequences and risks

* Simple and consistent with the existing constraints and clients.
* **Risk:** a refunded purchase inflates both income and that category's spending for the month,
  so the savings rate stays right but category totals and budget usage overstate net spending.
  The workaround is to edit the original expense down to the net amount. Documented in
  [CASE_STUDY.md](../CASE_STUDY.md#limitations).

## References

* `backend/app/Services/DefaultCategories.php` (`refunds`), `backend/app/Services/TransactionService.php`
* `backend/tests/Feature/FinancialRulesTest.php`
