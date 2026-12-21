<?php

namespace App\Repositories\Eloquent;

use App\Models\Transaction;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class EloquentTransactionRepository implements TransactionRepositoryInterface
{
    public function findById(int $id): ?Transaction
    {
        return Transaction::find($id);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, Transaction>
     */
    public function findForPeriod(int $userId, Carbon $start, Carbon $end, array $filters = []): array
    {
        return $this->basePeriodQuery($userId, $start, $end, $filters)
            ->orderByDesc('occurred_at')
            ->get()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total_entradas: float, total_gastos: float}
     */
    public function totalsForPeriod(int $userId, Carbon $start, Carbon $end, array $filters = []): array
    {
        $query = $this->basePeriodQuery($userId, $start, $end, $filters);

        $totalIncome = (float) (clone $query)->where('type', 'income')->sum('amount');
        $totalExpense = (float) (clone $query)->where('type', 'expense')->sum('amount');

        return [
            'total_entradas' => round($totalIncome, 2),
            'total_gastos' => round($totalExpense, 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Transaction
    {
        return Transaction::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Transaction $transaction, array $data): Transaction
    {
        $transaction->update($data);

        return $transaction->refresh();
    }

    public function delete(Transaction $transaction): void
    {
        $transaction->delete();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function basePeriodQuery(int $userId, Carbon $start, Carbon $end, array $filters = []): Builder
    {
        $query = Transaction::query()
            ->where('user_id', $userId)
            ->whereBetween('occurred_at', [$start->toDateString(), $end->toDateString()]);

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        return $query;
    }
}
