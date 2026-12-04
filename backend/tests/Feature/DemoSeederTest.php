<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\Demo\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The portfolio walkthrough (docs/PORTFOLIO_DEMO.md) depends on the synthetic
 * demo user being reproducible and internally consistent.
 */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function seedAndFingerprint(): array
    {
        $this->seed(DemoUserSeeder::class);
        $user = User::query()->where('email', DemoUserSeeder::EMAIL)->firstOrFail();

        return [
            'transactions' => DB::table('transactions')->where('user_id', $user->id)
                ->selectRaw('type, currency, COUNT(*) AS n, SUM(amount) AS total')
                ->groupBy('type', 'currency')->orderBy('type')->orderBy('currency')
                ->get()->map(fn ($r) => (array) $r)->all(),
            'balances' => $user->accounts()->orderBy('name')->pluck('balance', 'name')->all(),
            'goals' => $user->goals()->orderBy('name')->pluck('current_amount', 'name')->all(),
            'budgets' => $user->budgets()->count(),
            'recurring' => $user->recurringTransactions()->count(),
        ];
    }

    public function test_demo_data_is_deterministic_and_reconciles(): void
    {
        $this->travelTo(Carbon::parse('2026-09-16 09:00', 'UTC'));

        $first = $this->seedAndFingerprint();
        $this->artisan('masroof:verify-balances')->assertSuccessful();

        User::query()->where('email', DemoUserSeeder::EMAIL)->firstOrFail()->forceDelete();
        $this->assertSame($first, $this->seedAndFingerprint());

        $this->assertSame(5, $first['budgets']);
        $this->assertSame(5, $first['recurring']);
        $this->assertCount(5, $first['balances']);
    }

    public function test_demo_data_uses_only_fictional_merchants(): void
    {
        $this->travelTo(Carbon::parse('2026-09-16 09:00', 'UTC'));
        $this->seed(DemoUserSeeder::class);

        $names = DB::table('transactions')->whereNotNull('merchant')->distinct()->pluck('merchant')
            ->merge(DB::table('accounts')->pluck('name'));

        foreach (['Bank of Palestine', 'Paltel', 'Jawwal', 'Upwork', 'Zara', 'IKEA', 'Cinema City', 'Pizza Inn'] as $real) {
            $this->assertNotContains($real, $names);
        }
    }

    public function test_demo_user_cannot_see_another_users_data(): void
    {
        $this->travelTo(Carbon::parse('2026-09-16 09:00', 'UTC'));
        $this->seed(DemoUserSeeder::class);
        $demo = User::query()->where('email', DemoUserSeeder::EMAIL)->firstOrFail();
        $foreignTransaction = $demo->transactions()->firstOrFail();
        $foreignAccount = $demo->accounts()->firstOrFail();

        $this->signIn(User::factory()->create());

        $this->getJson('/api/v1/transactions')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/accounts')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/transactions/{$foreignTransaction->id}")->assertNotFound();
        $this->patchJson("/api/v1/accounts/{$foreignAccount->id}", ['name' => 'x'])->assertNotFound();
        $this->deleteJson("/api/v1/transactions/{$foreignTransaction->id}")->assertNotFound();
        $this->getJson('/api/v1/dashboard')->assertOk();
        $this->assertSame($foreignAccount->balance, $foreignAccount->refresh()->balance);
    }
}
