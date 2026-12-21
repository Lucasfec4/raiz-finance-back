<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_routes_require_sanctum_authentication(): void
    {
        $this->getJson('/api/transactions')->assertUnauthorized();
        $this->getJson('/api/transactions/summary?cycle=monthly&date=2026-12-21')->assertUnauthorized();
        $this->postJson('/api/transactions', [])->assertUnauthorized();
        $this->getJson('/api/transactions/1')->assertUnauthorized();
        $this->putJson('/api/transactions/1', [])->assertUnauthorized();
        $this->deleteJson('/api/transactions/1')->assertUnauthorized();
    }

    public function test_authenticated_user_can_crud_own_transactions(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $categoryId = DB::table('categories')->insertGetId([
            'user_id' => $user->id,
            'name' => 'Mercado',
            'color' => '#3f5231',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $createResponse = $this->postJson('/api/transactions', [
            'category_id' => $categoryId,
            'type' => 'expense',
            'description' => 'Compras do mês',
            'amount' => 350.75,
            'occurred_at' => '2026-12-21',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.type', 'expense')
            ->assertJsonPath('data.description', 'Compras do mês');

        $transactionId = $createResponse->json('data.id');

        $this->getJson("/api/transactions/{$transactionId}")
            ->assertOk()
            ->assertJsonPath('data.id', $transactionId);

        $this->putJson("/api/transactions/{$transactionId}", [
            'category_id' => $categoryId,
            'type' => 'expense',
            'description' => 'Compras atualizadas',
            'amount' => 400.00,
            'occurred_at' => '2026-12-21',
        ])->assertOk()
            ->assertJsonPath('data.description', 'Compras atualizadas');

        $this->deleteJson("/api/transactions/{$transactionId}")
            ->assertNoContent();
    }

    public function test_user_cannot_view_update_or_delete_another_users_transaction(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $transactionBId = DB::table('transactions')->insertGetId([
            'user_id' => $userB->id,
            'category_id' => null,
            'type' => 'income',
            'description' => 'Salário B',
            'amount' => 5000.00,
            'occurred_at' => '2026-12-10',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($userA);

        $this->getJson("/api/transactions/{$transactionBId}")->assertForbidden();
        $this->putJson("/api/transactions/{$transactionBId}", [
            'type' => 'income',
            'description' => 'Alterado por A',
            'amount' => 1.00,
            'occurred_at' => '2026-12-10',
        ])->assertForbidden();
        $this->deleteJson("/api/transactions/{$transactionBId}")->assertForbidden();
    }

    public function test_summary_filters_by_cycle_date_type_and_category_id(): void
    {
        $user = User::factory()->create();
        $categoryFood = DB::table('categories')->insertGetId([
            'user_id' => $user->id,
            'name' => 'Alimentação',
            'color' => '#3f5231',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('transactions')->insert([
            [
                'user_id' => $user->id,
                'category_id' => null,
                'type' => 'income',
                'description' => 'Salário',
                'amount' => 3000.00,
                'occurred_at' => '2026-12-05',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $user->id,
                'category_id' => $categoryFood,
                'type' => 'expense',
                'description' => 'Almoço',
                'amount' => 200.00,
                'occurred_at' => '2026-12-15',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $user->id,
                'category_id' => $categoryFood,
                'type' => 'expense',
                'description' => 'Mês anterior',
                'amount' => 500.00,
                'occurred_at' => '2026-11-15',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/transactions/summary?cycle=monthly&date=2026-12-21')
            ->assertOk()
            ->assertJsonPath('total_entradas', 3000)
            ->assertJsonPath('total_gastos', 200)
            ->assertJsonPath('saldo', 2800);

        $this->getJson("/api/transactions/summary?cycle=monthly&date=2026-12-21&type=expense&category_id={$categoryFood}")
            ->assertOk()
            ->assertJsonPath('total_entradas', 0)
            ->assertJsonPath('total_gastos', 200);
    }

    public function test_store_rejects_zero_or_negative_amount(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => 0,
            'occurred_at' => '2026-12-21',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);

        $this->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => -10.50,
            'occurred_at' => '2026-12-21',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_store_rejects_invalid_type(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/transactions', [
            'type' => 'transfer',
            'amount' => 100.00,
            'occurred_at' => '2026-12-21',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);
    }

    public function test_store_rejects_missing_occurred_at(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => 100.00,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['occurred_at']);
    }
}
