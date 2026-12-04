import { test } from "@playwright/test";

import { login, setLocale, settle } from "./helpers";

/**
 * Captures the portfolio screenshots in docs/images/portfolio/ from the seeded,
 * synthetic demo user. Opt-in: CAPTURE=1 npx playwright test screenshots
 */
test.skip(!process.env.CAPTURE, "set CAPTURE=1 to refresh docs/images/portfolio");

const OUT = "../docs/images/portfolio";
const SHOTS = [
  { file: "01-dashboard-en.png", path: "/", locale: "en" },
  { file: "02-transactions-en.png", path: "/transactions", locale: "en" },
  { file: "03-budgets-en.png", path: "/budgets", locale: "en" },
  { file: "04-goals-en.png", path: "/goals", locale: "en" },
  { file: "05-analytics-en.png", path: "/analytics", locale: "en" },
  { file: "06-dashboard-ar-rtl.png", path: "/", locale: "ar" },
] as const;

// One login for all shots: the API allows 5 logins per minute per email and IP.
test("portfolio screenshots", async ({ page, context, baseURL }) => {
  test.setTimeout(180_000);
  await setLocale(context, baseURL!, "en");
  await login(page);
  for (const shot of SHOTS) {
    await setLocale(context, baseURL!, shot.locale);
    await page.goto(shot.path);
    await settle(page);
    await page.screenshot({ path: `${OUT}/${shot.file}` });
  }
});
