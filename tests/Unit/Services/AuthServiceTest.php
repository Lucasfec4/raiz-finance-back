<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\AuthService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    public function test_register_creates_user_through_repository_and_returns_token(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->name = 'Lucas Ferreira';
        $user->nickname = 'Lucas';
        $user->email = 'lucas@example.com';
        $user->shouldReceive('createToken')
            ->once()
            ->with('auth_token')
            ->andReturn((object) ['plainTextToken' => 'fake-sanctum-token']);

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with([
                'name' => 'Lucas Ferreira',
                'nickname' => 'Lucas',
                'email' => 'lucas@example.com',
                'password' => 'secret123',
            ])
            ->andReturn($user);

        $service = new AuthService($repository);

        $result = $service->register([
            'name' => 'Lucas Ferreira',
            'nickname' => 'Lucas',
            'email' => 'lucas@example.com',
            'password' => 'secret123',
        ]);

        $this->assertSame($user, $result['user']);
        $this->assertSame('fake-sanctum-token', $result['token']);
    }

    public function test_login_returns_user_and_token_when_credentials_are_valid(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->email = 'lucas@example.com';
        $user->password = Hash::make('secret123');
        $user->shouldReceive('createToken')
            ->once()
            ->with('auth_token')
            ->andReturn((object) ['plainTextToken' => 'valid-token']);

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmail')
            ->once()
            ->with('lucas@example.com')
            ->andReturn($user);

        $service = new AuthService($repository);

        $result = $service->login('lucas@example.com', 'secret123');

        $this->assertSame($user, $result['user']);
        $this->assertSame('valid-token', $result['token']);
    }

    public function test_login_throws_authentication_exception_when_password_is_invalid(): void
    {
        $user = new User;
        $user->email = 'lucas@example.com';
        $user->password = Hash::make('secret123');

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('findByEmail')
            ->once()
            ->with('lucas@example.com')
            ->andReturn($user);

        $service = new AuthService($repository);

        $this->expectException(AuthenticationException::class);

        $service->login('lucas@example.com', 'wrong-password');
    }
}
