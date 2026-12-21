<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DebtTest extends TestCase
{
    use RefreshDatabase;

    public function test_debt_routes_require_sanctum_authentication(): void
    {
        $this->getJson('/api/debts')->assertUnauthorized();
        $this->postJson('/api/debts', [])->assertUnauthorized();
        $this->getJson('/api/debts/1')->assertUnauthorized();
        $this->putJson('/api/debts/1', [])->assertUnauthorized();
        $this->deleteJson('/api/debts/1')->assertUnauthorized();
        $this->patchJson('/api/debts/1/status', ['status' => 'paid'])->assertUnauthorized();
    }

    public function test_debt_routes_reject_invalid_bearer_token(): void
    {
        $this->withHeader('Authorization', 'Bearer token-invalido')
            ->getJson('/api/debts')
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_crud_own_debt(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $createResponse = $this->postJson('/api/debts', [
            'type' => 'payable',
            'person_name' => 'João',
            'amount' => 250.00,
            'due_date' => '2026-12-30',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.type', 'payable')
            ->assertJsonPath('data.person_name', 'João');

        $debtId = $createResponse->json('data.id');

        $this->getJson("/api/debts/{$debtId}")
            ->assertOk()
            ->assertJsonPath('data.id', $debtId);

        $this->putJson("/api/debts/{$debtId}", [
            'type' => 'payable',
            'person_name' => 'João Silva',
            'amount' => 300.00,
            'due_date' => '2026-12-31',
        ])->assertOk()
            ->assertJsonPath('data.person_name', 'João Silva');

        $this->deleteJson("/api/debts/{$debtId}")->assertNoContent();

        $this->assertDatabaseMissing('debts', ['id' => $debtId]);
    }

    public function test_new_debt_always_starts_as_pending_without_paid_at(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/debts', [
            'type' => 'receivable',
            'person_name' => 'Maria',
            'amount' => 80.00,
            'due_date' => '2026-12-30',
            'status' => 'paid',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.paid_at', null);
    }

    public function test_index_filters_by_type_and_status_and_lists_only_own_debts(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->insertDebt($userA->id, ['type' => 'payable', 'status' => 'pending', 'person_name' => 'A-pagar-pendente']);
        $this->insertDebt($userA->id, ['type' => 'payable', 'status' => 'paid', 'person_name' => 'A-pagar-paga']);
        $this->insertDebt($userA->id, ['type' => 'receivable', 'status' => 'pending', 'person_name' => 'A-receber-pendente']);
        $this->insertDebt($userB->id, ['type' => 'payable', 'status' => 'pending', 'person_name' => 'Divida-do-B']);

        Sanctum::actingAs($userA);

        $this->getJson('/api/debts')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonMissing(['person_name' => 'Divida-do-B']);

        $this->getJson('/api/debts?type=payable')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/debts?status=pending')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/debts?type=payable&status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.person_name', 'A-pagar-pendente');
    }

    public function test_patch_status_to_paid_fills_paid_at_and_back_to_pending_clears_it(): void
    {
        $user = User::factory()->create();
        $debtId = $this->insertDebt($user->id, ['status' => 'pending']);
        Sanctum::actingAs($user);

        $paidResponse = $this->patchJson("/api/debts/{$debtId}/status", ['status' => 'paid']);

        $paidResponse->assertOk()->assertJsonPath('data.status', 'paid');
        $this->assertNotNull($paidResponse->json('data.paid_at'));
        $this->assertNotNull(DB::table('debts')->where('id', $debtId)->value('paid_at'));

        $pendingResponse = $this->patchJson("/api/debts/{$debtId}/status", ['status' => 'pending']);

        $pendingResponse->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.paid_at', null);
        $this->assertNull(DB::table('debts')->where('id', $debtId)->value('paid_at'));
    }

    public function test_user_cannot_access_update_delete_or_change_status_of_another_users_debt(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $debtBId = $this->insertDebt($userB->id, ['status' => 'pending']);
        Sanctum::actingAs($userA);

        $this->getJson("/api/debts/{$debtBId}")->assertForbidden();
        $this->putJson("/api/debts/{$debtBId}", [
            'type' => 'payable',
            'person_name' => 'Invasão',
            'amount' => 1.00,
            'due_date' => '2026-12-30',
        ])->assertForbidden();
        $this->patchJson("/api/debts/{$debtBId}/status", ['status' => 'paid'])->assertForbidden();
        $this->deleteJson("/api/debts/{$debtBId}")->assertForbidden();

        $this->assertDatabaseHas('debts', ['id' => $debtBId, 'status' => 'pending']);
    }

    public function test_store_rejects_zero_or_negative_amount(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach ([0, -10.50] as $invalidAmount) {
            $this->postJson('/api/debts', [
                'type' => 'payable',
                'person_name' => 'João',
                'amount' => $invalidAmount,
                'due_date' => '2026-12-30',
            ])->assertUnprocessable()
                ->assertJsonValidationErrors(['amount']);
        }
    }

    public function test_store_rejects_invalid_type_and_missing_fields(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/debts', [
            'type' => 'donation',
            'person_name' => 'João',
            'amount' => 100.00,
            'due_date' => '2026-12-30',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);

        $this->postJson('/api/debts', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'person_name', 'amount']);
    }

    public function test_patch_status_rejects_invalid_status(): void
    {
        $user = User::factory()->create();
        $debtId = $this->insertDebt($user->id, ['status' => 'pending']);
        Sanctum::actingAs($user);

        $this->patchJson("/api/debts/{$debtId}/status", ['status' => 'overdue'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->patchJson("/api/debts/{$debtId}/status", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_index_rejects_invalid_type_and_status_filters(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/debts?type=donation')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);

        $this->getJson('/api/debts?status=overdue')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function insertDebt(int $userId, array $overrides = []): int
    {
        return DB::table('debts')->insertGetId(array_merge([
            'user_id' => $userId,
            'type' => 'payable',
            'person_name' => 'João',
            'amount' => 250.00,
            'status' => 'pending',
            'due_date' => '2026-12-30',
            'paid_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
