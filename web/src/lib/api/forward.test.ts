import { describe, expect, it } from "vitest";

import { isSafeApiPath } from "./forward";

describe("isSafeApiPath", () => {
  it("accepts API resource paths", () => {
    expect(isSafeApiPath(["me"])).toBe(true);
    expect(isSafeApiPath(["reports", "exports", "01m90fc4y7th2kpk117yqk9321", "download"])).toBe(true);
    expect(isSafeApiPath(["notifications", "9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d", "read"])).toBe(true);
    expect(isSafeApiPath(["me", "sessions", "42"])).toBe(true);
    expect(isSafeApiPath(["notification-preferences"])).toBe(true);
  });

  it("rejects segments that could escape /api/v1 after decoding", () => {
    expect(isSafeApiPath([])).toBe(false);
    expect(isSafeApiPath([".."])).toBe(false);
    expect(isSafeApiPath(["."])).toBe(false);
    // Next.js decodes %2F and %5C inside a catch-all segment.
    expect(isSafeApiPath(["me/../../health"])).toBe(false);
    expect(isSafeApiPath(["me\\..\\..\\health"])).toBe(false);
    expect(isSafeApiPath(["me", ""])).toBe(false);
    expect(isSafeApiPath(["me?x=1"])).toBe(false);
    expect(isSafeApiPath(["me%2F"])).toBe(false);
  });
});
