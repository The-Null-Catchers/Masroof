# ADR 0004: Client-generated ULIDs make creates idempotent

* **Date:** 2026-12-04 (recorded retroactively; decided in the initial implementation, September 2026)
* **Status:** Accepted

## Context

The mobile app works offline and replays queued writes when it reconnects. A request may reach
the server while its response is lost, so the client retries. Without protection, a retried
transfer moves money twice.

## Decision

All user-owned records use **ULIDs**. Clients may send their own `id` on create:

* the same `id` again from the same user returns the existing record (HTTP 200) and changes
  nothing.
* an `id` that belongs to another user returns HTTP 409, which reveals nothing about that record.

Recurring generation is protected separately by a unique index on
`(recurring_transaction_id, recurring_occurrence_on)`.

## Alternatives considered

* **`Idempotency-Key` header with a stored response:** more general, but needs a key store and
  expiry policy.
* **Server-generated auto-increment IDs:** offline clients can't reference records they created
  before syncing.

## Consequences and risks

* Retries are safe by construction. `PortfolioMonthTest` resends a transfer and the balances stay
  unchanged.
* ULIDs embed a timestamp, which leaks roughly when a record was created. That's acceptable for
  a personal finance app where the owner is the only reader.

## References

* [offline-sync.md](../offline-sync.md), `backend/tests/Feature/TransactionTest.php`
  (`test_client_generated_id_makes_create_idempotent`)
