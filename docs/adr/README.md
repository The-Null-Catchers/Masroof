# Architecture decision records

Significant decisions for Masroof, with context, alternatives and consequences. The format and
rules are in [ADR 0001](0001-record-architecture-decisions.md). Accepted ADRs are not edited.
A changed decision gets a new ADR, and the old one is marked `Superseded by ADR NNNN`.

| # | Decision | Status | Date |
|--:|----------|--------|------|
| [0001](0001-record-architecture-decisions.md) | Record architecture decisions | Accepted | 2026-12-04 |
| [0002](0002-money-as-integer-minor-units.md) | Store money as integer minor units | Accepted (retroactive) | 2026-12-04 |
| [0003](0003-web-backend-for-frontend.md) | Keep API tokens out of the browser with a backend-for-frontend | Accepted (retroactive) | 2026-12-04 |
| [0004](0004-client-ulids-for-idempotent-creates.md) | Client-generated ULIDs make creates idempotent | Accepted (retroactive) | 2026-12-04 |
| [0005](0005-deterministic-insights.md) | Insights are deterministic rules, not AI | Accepted (retroactive) | 2026-12-04 |
| [0006](0006-no-currency-conversion.md) | Never convert between currencies; total per currency | Accepted (retroactive) | 2026-12-04 |
| [0007](0007-refunds-recorded-as-income.md) | Refunds are recorded as income in the Refunds category | Accepted | 2026-12-04 |
| [0008](0008-exact-thresholds-and-truncated-progress.md) | Compare thresholds exactly and truncate progress percentages | Accepted | 2026-12-04 |
| [0009](0009-allowlist-bff-path-segments.md) | Allowlist BFF path segments | Accepted | 2026-12-04 |
| [0010](0010-browser-tests-against-a-live-stack.md) | Playwright browser tests run against a live, seeded stack | Accepted | 2026-12-04 |

"Retroactive" ADRs record decisions taken during the initial implementation (September 2026),
reconstructed from the code and existing documentation.
