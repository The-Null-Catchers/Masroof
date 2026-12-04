import { expect, type BrowserContext, type Page } from "@playwright/test";

/** Synthetic demo user created by `php artisan db:seed` (never seeded in production). */
export const DEMO = { email: "demo@masroof.app", password: "password1" };

export async function setLocale(context: BrowserContext, baseURL: string, locale: "ar" | "en") {
  await context.addCookies([{ name: "masroof_locale", value: locale, url: baseURL }]);
}

export async function login(page: Page, email = DEMO.email, password = DEMO.password) {
  await page.goto("/login");
  await page.locator("#email").fill(email);
  await page.locator("#password").fill(password);
  await page.keyboard.press("Enter");
  await page.waitForURL((url) => url.pathname === "/");
}

/** Same-origin JSON call through the BFF, using the page's httpOnly session cookie. */
export async function api(page: Page, method: "GET" | "POST", path: string, data?: unknown) {
  const origin = new URL(page.url()).origin;
  const response = await page.request.fetch(`/api/backend/${path}`, {
    method,
    data,
    headers: { Origin: origin, Accept: "application/json" },
  });
  return response;
}

/** Waits for data to replace loading skeletons and for chart animations to settle. */
export async function settle(page: Page) {
  await page.waitForLoadState("networkidle");
  await expect(page.locator('[data-slot="skeleton"]')).toHaveCount(0);
  await page.waitForTimeout(1500);
}

export async function pick(page: Page, trigger: string, option: string | RegExp) {
  await page.locator(trigger).click();
  await page.getByRole("option", { name: option }).click();
}
