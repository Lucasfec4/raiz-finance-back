<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Contracts\MailServiceInterface;
use Carbon\Carbon;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly ?MailServiceInterface $mailService = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        $user = $this->userRepository->create([
            'name' => $data['name'],
            'nickname' => $data['nickname'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * @return array{user: User, token: string}
     *
     * @throws AuthenticationException
     */
    public function login(string $email, string $password): array
    {
        $user = $this->userRepository->findByEmail($email);

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw new AuthenticationException('Usuario ou senha incorreta');
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function forgotPassword(string $email): ?string
    {
        $user = $this->userRepository->findByEmail($email);

        if ($user === null) {
            return null;
        }

        $plainToken = Str::random(6);
        $expiresAt = Carbon::now()->addMinutes(5);

        $this->userRepository->storePasswordResetToken($user->email, $plainToken, $expiresAt);

        if ($this->mailService !== null) {
            $htmlBody = sprintf(
                '<html><body><h1>Recuperação de senha — RaizFinance</h1><p>Olá, %s.</p><p>Use o código abaixo em até <strong>5 minutos</strong> para redefinir sua senha:</p><p style="font-size:20px;font-weight:bold;">%s</p></body></html>',
                e($user->nickname),
                e($plainToken),
            );

            $this->mailService->sendHtml(
                toEmail: $user->email,
                toName: $user->nickname,
                subject: 'Recuperação de senha — RaizFinance',
                htmlBody: $htmlBody,
            );
        }

        return $plainToken;
    }

    public function verifyResetCode(string $email, string $token): void
    {
        $record = $this->userRepository->findPasswordResetToken($email);

        if ($record === null) {
            throw new RuntimeException('Código inválido ou expirado.');
        }

        $createdAt = Carbon::parse($record->created_at);
        if ($createdAt->copy()->addMinutes(5)->isPast()) {
            $this->userRepository->deletePasswordResetToken($email);
            throw new RuntimeException('Código inválido ou expirado.');
        }

        if (! hash_equals((string) $record->token, $token)) {
            throw new RuntimeException('Código inválido ou expirado.');
        }
    }

    public function resetPassword(string $email, string $token, string $newPassword): void
    {
        $this->verifyResetCode($email, $token);

        $user = $this->userRepository->findByEmail($email);

        if ($user === null) {
            throw new RuntimeException('Código inválido ou expirado.');
        }

        $this->userRepository->updatePassword($user, Hash::make($newPassword));
        $this->userRepository->deletePasswordResetToken($email);
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}
