# ADR 0005: Insights are deterministic rules, not AI

* **Date:** 2026-12-04 (recorded retroactively; decided in the initial implementation, September 2026)
* **Status:** Accepted

## Context

Users get hints such as "Groceries spending decreased 35%" or "a subscription price increased".
These touch money decisions, must be explainable and translatable into Arabic, and must not send
financial data to third parties.

## Decision

Insights are produced by `App\Services\Insights` rules: budget risk, category change against the
previous period, subscription increases, large purchases, unusual days, possible duplicates and
savings rate. Each rule returns a type, a severity and raw parameters, which are localized when
displayed. No machine learning or external model is involved.

## Alternatives considered

* **LLM-generated advice:** flexible wording, but non-deterministic, hard to test, can invent
  facts, and would ship transaction data to an external service.
* **No insights:** loses a useful part of the product.

## Consequences and risks

* Every insight is reproducible and unit-tested (`AnalyticsTest`).
* Rules are blunt. For example, rent shows up as a "large purchase" in the screenshots because
  the large-purchase rule ignores the fixed-cost flag. Refining a rule is a code change.

## References

* `backend/app/Services/Insights/`, `backend/tests/Feature/AnalyticsTest.php`
