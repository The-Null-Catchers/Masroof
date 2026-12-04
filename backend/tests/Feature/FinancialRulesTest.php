<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Services\TransactionService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regression coverage for the calculation rules documented in
 * docs/CASE_STUDY.md ("Calculation rules"): local-time month boundaries,
 * refunds and reversals, and export totals reconciling with analytics.
 */
class FinancialRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $wallet;

    private Category $groceries;

    private Category $refunds;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        // Asia/Hebron is UTC+3 in September 2026, so local midnight is 21:00 UTC.
        $this->travelTo(Carbon::parse('2026-09-20 09:00', 'UTC'));
        $this->user = $this->signIn(User::factory()->create(['timezone' => 'Asia/Hebron', 'currency' => 'ILS', 'locale' => 'en']));
        $this->wallet = $this->account($this->user, ['currency' => 'ILS', 'opening_balance' => 1_000_00]);
        $this->groceries = $this->category($this->user, 'expense', ['name' => 'Groceries']);
        $this->refunds = $this->category($this->user, 'income', ['name' => 'Refunds']);
    }

    private function tx(string $type, Category $category, int $minor, string $utc): string
    {
        return app(TransactionService::class)->create($this->user, [
            'type' => $type, 'account_id' => $this->wallet->id, 'category_id' => $category->id,
            'amount' => $minor, 'occurred_at' => Carbon::parse($utc, 'UTC'),
        ])->id;
    }

    private function budget(): string
    {
        return $this->postJson('/api/v1/budgets', [
            'name' => 'Groceries', 'period' => 'monthly', 'currency' => 'ILS', 'amount' => '500', 'category_ids' => [$this->groceries->id],
        ])->assertCreated()->json('data.id');
    }

    public function test_month_boundaries_follow_the_users_local_midnight(): void
    {
        $this->tx('expense', $this->groceries, 1_00, '2026-08-31 20:59:59'); // Aug 31 23:59:59 local: previous month
        $this->tx('expense', $this->groceries, 10_00, '2026-08-31 21:00:00'); // Sep 1 00:00:00 local: included
        $this->tx('expense', $this->groceries, 100_00, '2026-09-30 20:59:59'); // Sep 30 23:59:59 local: included
        $this->tx('expense', $this->groceries, 1000_00, '2026-09-30 21:00:00'); // Oct 1 00:00:00 local: next month

        $id = $this->budget();
        $this->getJson("/api/v1/budgets/{$id}")->assertJsonPath('data.progress.spent_minor', 110_00);
        $this->getJson('/api/v1/analytics/summary')
            ->assertJsonPath('data.period', ['start' => '2026-09-01', 'end' => '2026-09-30'])
            ->assertJsonPath('data.expense', 110_00)
            ->assertJsonPath('data.previous.expense', 1_00);
    }

    public function test_refunds_are_income_and_deleting_an_expense_reverses_it(): void
    {
        $id = $this->budget();
        $purchase = $this->tx('expense', $this->groceries, 120_00, '2026-09-10 10:00');
        $this->tx('income', $this->refunds, 20_00, '2026-09-12 10:00');

        // Rule: a refund is income in the Refunds category; it does not reduce category spending.
        $this->assertSame(1_000_00 - 120_00 + 20_00, $this->wallet->refresh()->balance);
        $this->getJson("/api/v1/budgets/{$id}")->assertJsonPath('data.progress.spent_minor', 120_00);
        $this->getJson('/api/v1/analytics/summary')
            ->assertJsonPath('data.income', 20_00)
            ->assertJsonPath('data.expense', 120_00);

        // Reversal: deleting the purchase restores the balance and the budget.
        $this->deleteJson("/api/v1/transactions/{$purchase}")->assertNoContent();
        $this->assertSame(1_000_00 + 20_00, $this->wallet->refresh()->balance);
        $this->getJson("/api/v1/budgets/{$id}")->assertJsonPath('data.progress.spent_minor', 0);
    }

    public function test_csv_export_reconciles_with_analytics_totals(): void
    {
        $salary = $this->category($this->user, 'income', ['name' => 'Salary']);
        $savings = $this->account($this->user, ['currency' => 'ILS', 'name' => 'Savings']);
        $this->tx('income', $salary, 5_200_00, '2026-09-01 06:00');
        foreach ([33_33, 33_33, 33_34, 0_01, 1_234_56] as $i => $minor) {
            $this->tx('expense', $this->groceries, $minor, sprintf('2026-09-%02d 12:00', $i + 2));
        }
        app(TransactionService::class)->create($this->user, [
            'type' => 'transfer', 'account_id' => $this->wallet->id, 'transfer_account_id' => $savings->id,
            'amount' => 500_00, 'occurred_at' => Carbon::parse('2026-09-03 09:00', 'UTC'),
        ]);

        $exportId = $this->postJson('/api/v1/reports/exports', ['type' => 'transactions', 'format' => 'csv', 'from' => '2026-09-01', 'to' => '2026-09-30'])
            ->assertAccepted()->json('data.id');
        $csv = $this->get("/api/v1/reports/exports/{$exportId}/download")->assertOk()->streamedContent();

        $rows = array_map(str_getcsv(...), array_slice(preg_split('/\r?\n/', trim(ltrim($csv, "\u{FEFF}"))), 1));
        $income = $expense = 0;
        foreach ($rows as $row) {
            $minor = Money::toMinor($row[5], $row[6]);
            match ($row[1]) {
                __('reports.types.income') => $income += $minor,
                __('reports.types.expense') => $expense -= $minor,
                default => null, // transfers move money between accounts; they are neither
            };
        }

        $summary = $this->getJson('/api/v1/analytics/summary')->json('data');
        $this->assertCount(7, $rows);
        $this->assertSame($summary['income'], $income);
        $this->assertSame($summary['expense'], $expense);
        $this->assertSame(1_334_57, $expense);
    }

    public function test_budget_report_never_rounds_progress_up_to_one_hundred_percent(): void
    {
        $this->budget(); // 500.00
        $this->tx('expense', $this->groceries, 499_80, '2026-09-10 10:00'); // 99.96%

        $exportId = $this->postJson('/api/v1/reports/exports', ['type' => 'budgets', 'format' => 'csv'])->assertAccepted()->json('data.id');
        $csv = $this->get("/api/v1/reports/exports/{$exportId}/download")->assertOk()->streamedContent();

        $this->assertStringContainsString('99%', $csv);
        $this->assertStringNotContainsString('100%', $csv);
    }
}
