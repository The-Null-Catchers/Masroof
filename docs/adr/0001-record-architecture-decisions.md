# ADR 0001: Record architecture decisions

* **Date:** 2026-12-04
* **Status:** Accepted

## Context

Masroof's significant decisions (money representation, the web BFF, idempotent IDs, rule-based
insights) were documented across `architecture.md`, code comments and pull requests, with no
record of the alternatives or trade-offs. New contributors and portfolio reviewers had to piece
together *why* from *what*.

## Decision

Keep Architecture Decision Records in `docs/adr/`, numbered sequentially (`NNNN-title.md`) and
indexed in [README.md](README.md). Every ADR has these sections: title and number, date, status,
context, decision and rationale, alternatives considered, consequences and risks, and references.

Accepted ADRs are never rewritten. When a decision changes, a new ADR supersedes it, and the old
one's status becomes `Superseded by ADR NNNN` (the only edit an accepted ADR may receive).
Decisions that predate this log are recorded retroactively and say so.

## Alternatives considered

* **Keep decisions only in `architecture.md`:** describes the current state but loses
  alternatives and history when the text is edited.
* **Pull request descriptions only:** hard to find and tied to GitHub.

## Consequences and risks

* One more document to update with significant changes. Reviewers should ask for an ADR when a
  pull request changes a recorded decision.
* Retroactive ADRs reconstruct reasoning from code and docs and may miss context the original
  authors had.

## References

* Michael Nygard, "Documenting Architecture Decisions" (2011)
* [docs/architecture.md](../architecture.md)
