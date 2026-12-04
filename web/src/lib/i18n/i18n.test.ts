import { describe, expect, it } from "vitest";

import { ar } from "./ar";
import { en } from "./en";
import { directionOf, interpolate, negotiateLocale } from ".";
import { plural } from "./plural";

/** Plural form sets differ per language (Arabic has six forms), so they count as one key. */
function isPlural(value: object): boolean {
  return "other" in value && Object.values(value).every((v) => typeof v === "string");
}

function keys(value: unknown, prefix = ""): string[] {
  if (typeof value !== "object" || value === null || Array.isArray(value) || isPlural(value)) return [prefix];
  return Object.entries(value).flatMap(([k, v]) => keys(v, prefix ? `${prefix}.${k}` : k));
}

describe("i18n", () => {
  it("Arabic and English dictionaries have identical keys", () => {
    expect(keys(ar).sort()).toEqual(keys(en).sort());
  });

  it("negotiates supported locales by quality", () => {
    expect(negotiateLocale("fr-FR,en;q=0.8,ar;q=0.5")).toBe("en");
    expect(negotiateLocale("ar-PS")).toBe("ar");
    expect(negotiateLocale(null)).toBe("ar");
  });

  it("maps direction and interpolates", () => {
    expect(directionOf("ar")).toBe("rtl");
    expect(directionOf("en")).toBe("ltr");
    expect(interpolate("Hello, {name}", { name: "Sara" })).toBe("Hello, Sara");
  });

  it("uses English and Arabic plural forms", () => {
    expect(plural("en", en.budgets.daysLeft, 1)).toBe("1 day left");
    expect(plural("en", en.budgets.daysLeft, 5)).toBe("5 days left");
    expect(plural("ar", ar.budgets.daysLeft, 1)).toBe("متبقٍ يوم واحد");
    expect(plural("ar", ar.budgets.daysLeft, 2)).toBe("متبقٍ يومان");
    expect(plural("ar", ar.budgets.daysLeft, 7)).toBe("متبقٍ 7 أيام");
    expect(plural("ar", ar.budgets.daysLeft, 28)).toBe("متبقٍ 28 يومًا");
    expect(plural("ar", ar.analytics.monthsAgo, 11)).toBe("قبل 11 شهرًا");
    expect(plural("en", en.analytics.visits, 1)).toBe("Once");
  });
});
