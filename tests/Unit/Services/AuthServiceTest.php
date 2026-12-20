<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\AuthService;
use App\Services\Contracts\MailServiceInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    private UserRepositoryInterface&MockInterface $userRepository;

    private MailServiceInterface&MockInterface $mailService;

    private AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->mailService = Mockery::mock(MailServiceInterface::class);
        $this->authService = new AuthService(
            userRepository: $this->userRepository,
            mailService: $this->mailService,
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Mockery::close();

        parent::tearDown();
    }

    public function test_register_hashes_password_before_persisting_user(): void
    {
        $plainPassword = 'SenhaForte@123';
        $payload = [
            'name' => 'Lucas Ferreira',
            'nickname' => 'lucas',
            'email' => 'lucas@example.com',
            'password' => $plainPassword,
        ];

        $this->userRepository
            ->shouldReceive('create')
            ->once()
            ->withArgs(function (array $data) use ($plainPassword): bool {
                return $data['name'] === 'Lucas Ferreira'
                    && $data['nickname'] === 'lucas'
                    && $data['email'] === 'lucas@example.com'
                    && $data['password'] !== $plainPassword
                    && Hash::check($plainPassword, $data['password']);
            })
            ->andReturnUsing(fn (array $data): User => new User($data));

        $user = $this->authService->register($payload);

        $this->assertSame('Lucas Ferreira', $user->name);
        $this->assertSame('lucas', $user->nickname);
        $this->assertSame('lucas@example.com', $user->email);
    }

    public function test_login_validates_password_with_hash_check_and_succeeds(): void
    {
        $plainPassword = 'SenhaForte@123';
        $user = Mockery::mock(User::class)->makePartial();
        $user->name = 'Lucas Ferreira';
        $user->nickname = 'lucas';
        $user->email = 'lucas@example.com';
        $user->password = Hash::make($plainPassword);

        $tokenResult = (object) ['plainTextToken' => 'fake-sanctum-token'];
        $user->shouldReceive('createToken')
            ->once()
            ->with('auth_token')
            ->andReturn($tokenResult);

        $this->userRepository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('lucas@example.com')
            ->andReturn($user);

        $result = $this->authService->login('lucas@example.com', $plainPassword);

        $this->assertSame($user, $result['user']);
        $this->assertSame('fake-sanctum-token', $result['token']);
    }

    public function test_login_fails_with_wrong_password_returning_exact_message(): void
    {
        $user = new User([
            'name' => 'Lucas Ferreira',
            'nickname' => 'lucas',
            'email' => 'lucas@example.com',
            'password' => Hash::make('SenhaCorreta@123'),
        ]);

        $this->userRepository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('lucas@example.com')
            ->andReturn($user);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Usuario ou senha incorreta');

        $this->authService->login('lucas@example.com', 'SenhaErrada@999');
    }

    public function test_login_fails_when_user_does_not_exist_returning_exact_message(): void
    {
        $this->userRepository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('naoexiste@example.com')
            ->andReturnNull();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Usuario ou senha incorreta');

        $this->authService->login('naoexiste@example.com', 'QualquerSenha@123');
    }

    public function test_forgot_password_stores_hashed_token_expiring_in_five_minutes_and_sends_html_email(): void
    {
        $now = Carbon::create(2026, 12, 20, 19, 0, 0);
        Carbon::setTestNow($now);

        $user = new User([
            'name' => 'Lucas Ferreira',
            'nickname' => 'lucas',
            'email' => 'lucas@example.com',
        ]);

        $this->userRepository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('lucas@example.com')
            ->andReturn($user);

        $this->userRepository
            ->shouldReceive('storePasswordResetToken')
            ->once()
            ->withArgs(function (string $email, string $hashedToken, Carbon $expiresAt) use ($now): bool {
                $hashInfo = Hash::info($hashedToken);

                return $email === 'lucas@example.com'
                    && $hashInfo['algo'] !== null
                    && $expiresAt->equalTo($now->copy()->addMinutes(5));
            });

        $this->mailService
            ->shouldReceive('sendHtml')
            ->once()
            ->withArgs(function (string $toEmail, string $toName, string $subject, string $htmlBody): bool {
                return $toEmail === 'lucas@example.com'
                    && $toName === 'lucas'
                    && $subject !== ''
                    && str_contains($htmlBody, '<')
                    && str_contains($htmlBody, '>');
            })
            ->andReturnTrue();

        $this->authService->forgotPassword('lucas@example.com');
    }

    public function test_forgot_password_does_not_send_email_when_user_is_not_found(): void
    {
        $this->userRepository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('desconhecido@example.com')
            ->andReturnNull();

        $this->userRepository->shouldNotReceive('storePasswordResetToken');
        $this->mailService->shouldNotReceive('sendHtml');

        $this->authService->forgotPassword('desconhecido@example.com');
    }
}
