<?php

namespace App\Repositories\Contracts;

use App\Models\Transaction;
use Carbon\Carbon;

interface TransactionRepositoryInterface
{
    public function findById(int $id): ?Transaction;

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, Transaction>
     */
    public function findForPeriod(int $userId, Carbon $start, Carbon $end, array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total_entradas: float, total_gastos: float}
     */
    public function totalsForPeriod(int $userId, Carbon $start, Carbon $end, array $filters = []): array;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Transaction;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Transaction $transaction, array $data): Transaction;

    public function delete(Transaction $transaction): void;
}
