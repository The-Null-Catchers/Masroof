import { expect, test } from "@playwright/test";

import { api, login, pick, setLocale } from "./helpers";

/**
 * The portfolio walkthrough (docs/PORTFOLIO_DEMO.md, steps 1–12) driven through the
 * real UI. Each run registers a new synthetic account, so it never touches the
 * seeded demo user's data and can be repeated against the same database.
 */
test.describe.configure({ mode: "serial" });

const stamp = Date.now();
const user = { name: "Sample Tester", email: `walkthrough-${stamp}@example.test`, password: "password1" };

test("synthetic account: income, expense, budget, goal, analytics, report, language, isolation", async ({
  page,
  context,
  baseURL,
  browser,
}) => {
  test.setTimeout(180_000); // twelve steps, including a background report export
  await setLocale(context, baseURL!, "en");

  // 1. Create a synthetic account.
  await page.goto("/register");
  await page.locator("#name").fill(user.name);
  await page.locator("#email").fill(user.email);
  await page.locator("#password").fill(user.password);
  await page.locator("#password_confirmation").fill(user.password);
  await page.getByRole("button", { name: "Create account" }).click();
  await page.waitForURL(/\/onboarding/);
  for (let i = 0; i < 8 && page.url().includes("/onboarding"); i++) {
    await page.getByRole("button", { name: "Skip" }).click();
    await page.waitForTimeout(250);
  }
  await page.waitForURL((url) => url.pathname === "/");

  // A new account starts empty: no invented balances or sample figures.
  await page.goto("/transactions");
  await expect(page.getByText("No transactions yet")).toBeVisible();

  const account = await api(page, "POST", "accounts", { name: "Everyday account", type: "bank", currency: "ILS" });
  expect(account.status()).toBe(201);
  await page.reload(); // the account was created outside the UI's query cache

  // 2. Add income.
  await page.getByRole("button", { name: "Add transaction" }).first().click();
  const dialog = page.getByRole("dialog");
  await dialog.getByRole("tab", { name: "Income" }).click();
  await dialog.locator("#amount").fill("4200");
  await pick(page, "#category", "Salary");
  await dialog.locator("#merchant").fill("Sample Employer");
  await dialog.getByRole("button", { name: "Save" }).click();
  await expect(dialog).toBeHidden();
  await expect(page.getByText("Sample Employer")).toBeVisible();

  // 3–4. Add a categorized expense.
  await page.getByRole("button", { name: "Add transaction" }).first().click();
  await dialog.locator("#amount").fill("84.75");
  await pick(page, "#category", "Groceries");
  await dialog.locator("#merchant").fill("Sample Grocer");
  await dialog.getByRole("button", { name: "Save" }).click();
  await expect(dialog).toBeHidden();
  const expenseRow = page.getByRole("row").filter({ hasText: "Sample Grocer" });
  await expect(expenseRow).toContainText("Groceries");
  await expect(expenseRow).toContainText("84.75");

  // Search and filtering.
  await page.getByPlaceholder("Search merchant or note").fill("Grocer");
  await expect(page.getByText("Sample Employer")).toBeHidden();
  await expect(page.getByText("Sample Grocer")).toBeVisible();

  // 5–6. Create a monthly grocery budget and see it exceeded by 4.75.
  await page.goto("/budgets");
  await page.getByRole("button", { name: "Create budget" }).first().click();
  await dialog.locator("#budget-name").fill("Groceries");
  await dialog.locator("#budget-amount").fill("80");
  await dialog.getByRole("button", { name: "Groceries" }).click();
  await dialog.getByRole("button", { name: "Save" }).click();
  await expect(dialog).toBeHidden();
  await expect(page.getByText("Over budget")).toBeVisible();
  await expect(page.getByText(/Over by/)).toContainText("4.75");

  // 7. Create a savings goal and add money to it.
  await page.goto("/goals");
  await page.getByRole("button", { name: "New goal" }).first().click();
  await dialog.locator("#goal-name").fill("Emergency fund");
  await dialog.locator("#goal-target").fill("1000");
  await dialog.getByRole("button", { name: "Save" }).click();
  await expect(dialog).toBeHidden();
  await page.getByRole("button", { name: "Add money" }).first().click();
  await dialog.locator("#goal-money-amount").fill("250");
  await dialog.getByRole("button", { name: /Save|Add money/ }).click();
  await expect(dialog).toBeHidden();
  await expect(page.getByText("25%").first()).toBeVisible();

  // 8–9. Category analytics and the monthly summary.
  await page.goto("/analytics");
  await expect(page.getByText("4,200.00").first()).toBeVisible();
  await expect(page.getByText("84.75").first()).toBeVisible();
  await expect(page.getByText("Groceries").first()).toBeVisible();

  // 10. Export a transactions report and check it matches what was entered.
  await page.goto("/reports");
  await page.getByRole("button", { name: /^Transactions/ }).click();
  await pick(page, "#report-format", "CSV");
  await page.getByRole("button", { name: "Generate" }).click();
  const download = page.getByRole("link", { name: "Download" }).first();
  await expect(download).toBeVisible({ timeout: 30_000 });
  const csv = await (await page.request.get((await download.getAttribute("href"))!)).text();
  expect(csv).toContain("Sample Grocer");
  expect(csv).toContain("-84.75");
  expect(csv).toContain("4200.00");

  // 11. Switch to Arabic (RTL) and back to English (LTR).
  await page.goto("/");
  await page.getByRole("button", { name: "العربية" }).click();
  await expect(page.locator("html")).toHaveAttribute("dir", "rtl");
  await expect(page.getByRole("link", { name: "المعاملات" }).first()).toBeVisible();
  await page.getByRole("button", { name: "English" }).click();
  await expect(page.locator("html")).toHaveAttribute("dir", "ltr");

  // 12. Data isolation: another user's record is a 404 and never listed.
  const demoContext = await browser.newContext({ baseURL });
  const demoPage = await demoContext.newPage();
  await login(demoPage);
  const demoTransactions = await (await api(demoPage, "GET", "transactions?per_page=1")).json();
  const foreignId: string = demoTransactions.data[0].id;
  await demoContext.close();

  expect((await api(page, "GET", `transactions/${foreignId}`)).status()).toBe(404);
  const own = await (await api(page, "GET", "transactions")).json();
  expect(own.data.map((t: { id: string }) => t.id)).not.toContain(foreignId);
  expect(own.data).toHaveLength(2);
});
