<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_nickname_and_receives_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Lucas Ferreira',
            'nickname' => 'Lucas',
            'email' => 'lucas@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'nickname', 'email'],
                'token',
            ])
            ->assertJsonMissingPath('user.password');

        $this->assertDatabaseHas('users', [
            'name' => 'Lucas Ferreira',
            'nickname' => 'Lucas',
            'email' => 'lucas@example.com',
        ]);
    }

    public function test_register_validates_required_fields_and_unique_email(): void
    {
        User::factory()->create([
            'email' => 'lucas@example.com',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => '',
            'nickname' => '',
            'email' => 'lucas@example.com',
            'password' => '123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'nickname', 'email', 'password']);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'lucas@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'lucas@example.com',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'nickname', 'email'],
                'token',
            ])
            ->assertJsonMissingPath('user.password');
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'lucas@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'lucas@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_can_fetch_profile_and_logout(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', $user->email);

        $this->postJson('/api/auth/logout')
            ->assertOk();
    }

    public function test_unauthenticated_user_cannot_access_profile(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_user_can_request_and_reset_password(): void
    {
        $user = User::factory()->create([
            'email' => 'lucas@example.com',
            'password' => Hash::make('old-password'),
        ]);

        $forgotResponse = $this->postJson('/api/auth/forgot-password', [
            'email' => 'lucas@example.com',
        ]);

        $forgotResponse->assertOk();

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'lucas@example.com',
        ]);

        $token = $forgotResponse->json('token');

        $resetResponse = $this->postJson('/api/auth/reset-password', [
            'email' => 'lucas@example.com',
            'token' => $token,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $resetResponse->assertOk();

        $user->refresh();
        $this->assertTrue(Hash::check('new-password123', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'lucas@example.com',
        ]);
    }
}
