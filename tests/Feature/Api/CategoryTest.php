<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_routes_require_sanctum_authentication(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->postJson('/api/categories', ['name' => 'Teste'])->assertUnauthorized();
        $this->putJson('/api/categories/1', ['name' => 'Teste'])->assertUnauthorized();
        $this->deleteJson('/api/categories/1')->assertUnauthorized();
    }

    public function test_category_routes_reject_invalid_bearer_token(): void
    {
        $this->withHeader('Authorization', 'Bearer token-invalido')
            ->getJson('/api/categories')
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_list_update_and_delete_own_category(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $createResponse = $this->postJson('/api/categories', [
            'name' => 'Assinaturas',
            'color' => '#3f5231',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'Assinaturas')
            ->assertJsonPath('data.color', '#3f5231');

        $categoryId = $createResponse->json('data.id');

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Assinaturas']);

        $this->putJson("/api/categories/{$categoryId}", [
            'name' => 'Streaming',
            'color' => '#4a6b51',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Streaming');

        $this->deleteJson("/api/categories/{$categoryId}")
            ->assertNoContent();
    }

    public function test_store_rejects_empty_category_name(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/categories', [
            'name' => '',
            'color' => '#3f5231',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_user_cannot_update_or_delete_system_default_category(): void
    {
        $defaultCategoryId = DB::table('categories')->insertGetId([
            'user_id' => null,
            'name' => 'Alimentação',
            'color' => '#3f5231',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson("/api/categories/{$defaultCategoryId}", ['name' => 'Alterado'])
            ->assertForbidden();

        $this->deleteJson("/api/categories/{$defaultCategoryId}")
            ->assertForbidden();
    }

    public function test_user_cannot_update_or_delete_another_users_category(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $categoryBId = DB::table('categories')->insertGetId([
            'user_id' => $userB->id,
            'name' => 'Privada B',
            'color' => '#9e734c',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($userA);

        $this->putJson("/api/categories/{$categoryBId}", ['name' => 'Invasão'])
            ->assertForbidden();

        $this->deleteJson("/api/categories/{$categoryBId}")
            ->assertForbidden();
    }
}
