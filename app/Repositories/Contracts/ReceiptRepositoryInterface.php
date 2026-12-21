<?php

namespace App\Repositories\Contracts;

use App\Models\Receipt;

interface ReceiptRepositoryInterface
{
    /**
     * @return array<int, Receipt>
     */
    public function allForUser(int $userId): array;

    public function findById(int $id): ?Receipt;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Receipt;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Receipt $receipt, array $data): Receipt;

    public function delete(Receipt $receipt): void;
}
