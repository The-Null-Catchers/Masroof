# ADR 0009: Allowlist BFF path segments

* **Date:** 2026-12-04
* **Status:** Accepted

## Context

The BFF route `/api/backend/[...path]` ([ADR 0003](0003-web-backend-for-frontend.md)) joined
the catch-all segments and forwarded them to `${MASROOF_API_URL}/api/v1/<path>` with the
user's bearer token. It rejected the literal segments `.` and `..`. However, Next.js decodes
`%2F` and `%5C` *inside* a segment, so `/api/backend/me%2F..%2F..%2Fhealth` arrived as the single
segment `me/../../health`, passed the check, and was resolved by `fetch` to `/api/health`. We
confirmed this against a running stack: `/api/health`, `/up` (and `/docs/api` outside production)
were reachable through the proxy **with the user's token attached**.

Impact was limited: the requests stay on the configured API host and carry the user's own
token. But the proxy's contract ("only `/api/v1`") was not enforced.

## Decision

Every segment must match `^[A-Za-z0-9_-]+$` (`isSafeApiPath` in `web/src/lib/api/forward.ts`);
anything else answers 404 before any upstream call. All real API paths consist of resource names,
ULIDs, UUIDs and integers, so the allowlist doesn't restrict legitimate use.

## Alternatives considered

* **Normalize with `new URL()` and check the prefix:** works, but relies on matching the
  upstream's normalization exactly, and backslash handling differs between parsers.
* **Denylist `/`, `\` and dots:** easy to get incomplete.
* **Mirror each API route in Next.js:** maximal control, a lot of duplication.

## Consequences and risks

* The proxy can only reach `/api/v1/*`. Verified live: the three escape URLs now return 404 and
  normal calls are unaffected.
* A future API route with other characters in a path segment (such as a dot) would need the
  pattern widened deliberately.

## References

* `web/src/lib/api/forward.ts`, `web/src/lib/api/forward.test.ts`
* OWASP: Server-Side Request Forgery and path traversal
