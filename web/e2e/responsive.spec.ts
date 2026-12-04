import { expect, test } from "@playwright/test";

import { login, setLocale, settle } from "./helpers";

const PAGES = ["/", "/transactions", "/accounts", "/budgets", "/goals", "/recurring", "/analytics", "/reports", "/settings"];

for (const locale of ["en", "ar"] as const) {
  test.describe(`mobile layout (${locale})`, () => {
    test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });

    test(`every page fits a 390px screen without horizontal scrolling (${locale})`, async ({ page, context, baseURL }) => {
      test.setTimeout(120_000);
      await setLocale(context, baseURL!, locale);
      await login(page);
      await expect(page.locator("html")).toHaveAttribute("dir", locale === "ar" ? "rtl" : "ltr");

      for (const path of PAGES) {
        await page.goto(path);
        await settle(page);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow, `${path} overflows by ${overflow}px`).toBeLessThanOrEqual(0);
      }

      // The bottom navigation replaces the sidebar; "More" opens the remaining sections.
      const bottomNav = page.getByRole("navigation", { name: "Main" }).last();
      await expect(bottomNav).toBeVisible();
      await bottomNav.getByRole("button").click();
      await expect(page.getByRole("dialog").getByRole("link").first()).toBeVisible();
    });
  });
}

test("desktop shows the sidebar and keyboard focus reaches the main actions", async ({ page, context, baseURL }) => {
  await setLocale(context, baseURL!, "en");
  await login(page);
  await settle(page);
  await expect(page.getByRole("complementary").getByRole("navigation", { name: "Main" })).toBeVisible();
  await page.getByRole("button", { name: "Add transaction" }).focus();
  await page.keyboard.press("Enter");
  await expect(page.getByRole("dialog", { name: "Add transaction" })).toBeVisible();
  await page.keyboard.press("Escape");
  await expect(page.getByRole("dialog")).toBeHidden();
});
