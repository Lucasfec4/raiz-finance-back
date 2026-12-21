<?php

namespace App\Repositories\Eloquent;

use App\Models\Debt;
use App\Repositories\Contracts\DebtRepositoryInterface;

class EloquentDebtRepository implements DebtRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, Debt>
     */
    public function filterForUser(int $userId, array $filters = []): array
    {
        $query = Debt::query()->where('user_id', $userId);

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    public function findById(int $id): ?Debt
    {
        return Debt::find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Debt
    {
        return Debt::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Debt $debt, array $data): Debt
    {
        $debt->update($data);

        return $debt->refresh();
    }

    public function delete(Debt $debt): void
    {
        $debt->delete();
    }
}
