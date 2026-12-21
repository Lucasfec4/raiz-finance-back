<?php

namespace App\Repositories\Eloquent;

use App\Models\Receipt;
use App\Repositories\Contracts\ReceiptRepositoryInterface;

class EloquentReceiptRepository implements ReceiptRepositoryInterface
{
    /**
     * @return array<int, Receipt>
     */
    public function allForUser(int $userId): array
    {
        return Receipt::where('user_id', $userId)
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    public function findById(int $id): ?Receipt
    {
        return Receipt::find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Receipt
    {
        return Receipt::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Receipt $receipt, array $data): Receipt
    {
        $receipt->update($data);

        return $receipt->refresh();
    }

    public function delete(Receipt $receipt): void
    {
        $receipt->delete();
    }
}
