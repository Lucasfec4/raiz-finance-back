<?php

namespace App\Repositories\Contracts;

use App\Models\Debt;

interface DebtRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, Debt>
     */
    public function filterForUser(int $userId, array $filters = []): array;

    public function findById(int $id): ?Debt;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Debt;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Debt $debt, array $data): Debt;

    public function delete(Debt $debt): void;
}
