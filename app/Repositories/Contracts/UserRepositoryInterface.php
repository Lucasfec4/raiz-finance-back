<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Carbon\Carbon;

interface UserRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User;

    public function findByEmail(string $email): ?User;

    public function storePasswordResetToken(string $email, string $hashedToken, Carbon $expiresAt): void;

    public function findPasswordResetToken(string $email): ?object;

    public function deletePasswordResetToken(string $email): void;

    public function updatePassword(User $user, string $hashedPassword): bool;
}
