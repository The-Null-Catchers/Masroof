# ADR 0003: Keep API tokens out of the browser with a backend-for-frontend

* **Date:** 2026-12-04 (recorded retroactively; decided in the initial implementation, September 2026)
* **Status:** Accepted

## Context

The Laravel API issues Sanctum personal access tokens to both the mobile app and the web app. A
token stored in `localStorage` or readable by JavaScript can be stolen by any XSS bug and used
from anywhere for up to 30 days.

## Decision

The Next.js app acts as a **backend-for-frontend (BFF)**:

* `POST /api/auth/login|register` exchanges credentials for a token server-side and stores it in an
  `httpOnly`, `SameSite=Lax` cookie (`Secure` in production).
* The browser calls the API only through the same-origin proxy `/api/backend/*`, which adds the
  bearer token on the server, forwards to `/api/v1/*`, and clears the cookie on 401.
* State-changing requests must carry a matching `Origin` header (CSRF defense in depth on top of
  `SameSite`).
* Mobile keeps its token in the Keychain or Keystore and calls the API directly.

## Alternatives considered

* **Token in `localStorage`:** simplest, but readable by any injected script.
* **Sanctum SPA cookie sessions:** needs the API and web on one registrable domain, plus
  CSRF-cookie plumbing, and doesn't fit the mobile token flow.

## Consequences and risks

* Browser JavaScript never sees the token.
* The proxy must not become a general forwarder. [ADR 0009](0009-allowlist-bff-path-segments.md)
  restricts which paths it may reach.
* Every browser request takes an extra hop through Next.js.

## References

* `web/src/app/api/auth/[action]/route.ts`, `web/src/app/api/backend/[...path]/route.ts`
* `web/src/lib/api/forward.ts`, [architecture.md § Authentication](../architecture.md#authentication)
