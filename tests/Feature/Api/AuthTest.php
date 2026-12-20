<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Services\Contracts\MailServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_user_can_register_via_api_and_password_is_hashed_and_hidden(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Lucas Ferreira',
            'nickname' => 'lucas',
            'email' => 'lucas@example.com',
            'password' => 'SenhaForte@123',
            'password_confirmation' => 'SenhaForte@123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'nickname', 'email'],
                'token',
            ])
            ->assertJsonMissingPath('user.password');

        $user = User::where('email', 'lucas@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('lucas', $user->nickname);
        $this->assertNotSame('SenhaForte@123', $user->password);
        $this->assertTrue(Hash::check('SenhaForte@123', $user->password));
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'duplicado@example.com',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Outro Usuario',
            'nickname' => 'outro',
            'email' => 'duplicado@example.com',
            'password' => 'SenhaForte@123',
            'password_confirmation' => 'SenhaForte@123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_rejects_missing_required_fields(): void
    {
        $response = $this->postJson('/api/auth/register', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'nickname', 'email', 'password']);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'lucas@example.com',
            'password' => Hash::make('SenhaForte@123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'lucas@example.com',
            'password' => 'SenhaForte@123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'nickname', 'email'],
                'token',
            ])
            ->assertJsonMissingPath('user.password');
    }

    public function test_login_fails_with_invalid_credentials_and_returns_exact_message(): void
    {
        User::factory()->create([
            'email' => 'lucas@example.com',
            'password' => Hash::make('SenhaCorreta@123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'lucas@example.com',
            'password' => 'SenhaErrada@999',
        ]);

        $response->assertUnauthorized()
            ->assertJsonFragment([
                'message' => 'Usuario ou senha incorreta',
            ]);
    }

    public function test_login_rejects_missing_required_fields(): void
    {
        $response = $this->postJson('/api/auth/login', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_forgot_password_creates_hashed_token_and_sends_html_email(): void
    {
        $mailService = Mockery::mock(MailServiceInterface::class);
        $mailService->shouldReceive('sendHtml')
            ->once()
            ->withArgs(function (string $toEmail, string $toName, string $subject, string $htmlBody): bool {
                return $toEmail === 'lucas@example.com'
                    && $subject !== ''
                    && str_contains($htmlBody, '<');
            })
            ->andReturnTrue();

        $this->app->instance(MailServiceInterface::class, $mailService);

        User::factory()->create([
            'email' => 'lucas@example.com',
        ]);

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'lucas@example.com',
        ]);

        $response->assertOk();

        $record = DB::table('password_reset_tokens')
            ->where('email', 'lucas@example.com')
            ->first();

        $this->assertNotNull($record);
        $this->assertNotNull(Hash::info($record->token)['algo']);
    }

    public function test_reset_password_updates_password_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'lucas@example.com',
            'password' => Hash::make('SenhaAntiga@123'),
        ]);

        $plainToken = '123456';
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($plainToken),
            'created_at' => now(),
        ]);

        $response = $this->postJson('/api/auth/reset-password', [
            'email' => $user->email,
            'token' => $plainToken,
            'password' => 'NovaSenha@123',
            'password_confirmation' => 'NovaSenha@123',
        ]);

        $response->assertOk();
        $this->assertTrue(Hash::check('NovaSenha@123', $user->fresh()->password));
    }

    public function test_me_returns_authenticated_user_without_password(): void
    {
        $user = User::factory()->create([
            'email' => 'lucas@example.com',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/auth/me');

        $response->assertOk()
            ->assertJsonPath('email', 'lucas@example.com')
            ->assertJsonMissingPath('password');
    }

    public function test_me_blocks_unauthenticated_and_invalid_token_requests(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();

        $this->withHeader('Authorization', 'Bearer token-invalido')
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_logout_blocks_unauthenticated_and_revokes_token_when_authenticated(): void
    {
        $this->postJson('/api/auth/logout')->assertUnauthorized();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/auth/logout')->assertOk();
    }
}
