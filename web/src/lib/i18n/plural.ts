import type { Locale } from "@/lib/types";

/**
 * CLDR plural forms. English uses `one`/`other`; Arabic also uses `zero`, `two`,
 * `few` (3–10) and `many` (11–99). Missing forms fall back to `other`.
 */
export type PluralForms = { other: string } & Partial<Record<Exclude<Intl.LDMLPluralRule, "other">, string>>;

const rules: Partial<Record<Locale, Intl.PluralRules>> = {};

/** Picks the plural form for `count` and replaces `{count}` (and any other `{name}`). */
export function plural(locale: Locale, forms: PluralForms, count: number, values: Record<string, string | number> = {}): string {
  const rule = (rules[locale] ??= new Intl.PluralRules(locale)).select(count);
  const template = forms[rule] ?? forms.other;
  const all: Record<string, string | number> = { count, ...values };
  return template.replace(/\{(\w+)\}/g, (_, key: string) => String(all[key] ?? `{${key}}`));
}
