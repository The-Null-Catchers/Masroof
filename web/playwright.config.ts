import { defineConfig, devices } from "@playwright/test";

/**
 * Browser tests for the portfolio walkthrough (docs/PORTFOLIO_DEMO.md).
 *
 * They drive a running stack (Laravel API + queue worker + this app) seeded with
 * `php artisan migrate:fresh --seed`; they do not start servers themselves.
 * E2E_BASE_URL defaults to http://localhost:3000.
 */
export default defineConfig({
  testDir: "./e2e",
  workers: 1,
  timeout: 60_000,
  expect: { timeout: 15_000 },
  reporter: [["list"]],
  use: {
    baseURL: process.env.E2E_BASE_URL ?? "http://localhost:3000",
    locale: "en-US",
    timezoneId: "Asia/Hebron",
    trace: "retain-on-failure",
  },
  projects: [{ name: "chromium", use: { ...devices["Desktop Chrome"], viewport: { width: 1440, height: 900 } } }],
});
