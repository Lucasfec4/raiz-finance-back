<?php

namespace App\Services;

use App\Models\Receipt;
use App\Repositories\Contracts\ReceiptRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ReceiptService
{
    public function __construct(
        private readonly ReceiptRepositoryInterface $receiptRepository,
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly Filesystem $storage,
    ) {}

    /**
     * @return array<int, Receipt>
     */
    public function listForUser(int $userId): array
    {
        return $this->receiptRepository->allForUser($userId);
    }

    public function findOwned(int $userId, int $receiptId): Receipt
    {
        $receipt = $this->receiptRepository->findById($receiptId);

        if ($receipt === null) {
            throw new NotFoundHttpException('Comprovante não encontrado.');
        }

        if ($receipt->user_id !== $userId) {
            throw new AccessDeniedHttpException('Você não tem permissão para acessar este comprovante.');
        }

        return $receipt;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upload(int $userId, UploadedFile $file, array $data): Receipt
    {
        $transactionId = $data['transaction_id'] ?? null;

        if ($transactionId !== null) {
            $this->assertTransactionBelongsToUser($userId, (int) $transactionId);
        }

        $filePath = $this->storage->putFile("receipts/{$userId}", $file);

        return $this->receiptRepository->create([
            'user_id' => $userId,
            'transaction_id' => $transactionId !== null ? (int) $transactionId : null,
            'title' => $data['title'] ?? null,
            'file_path' => $filePath,
            'original_name' => $file->getClientOriginalName(),
            'file_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize() ?: 0,
            'issued_at' => $data['issued_at'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $userId, int $receiptId, array $data): Receipt
    {
        $receipt = $this->findOwned($userId, $receiptId);

        if (array_key_exists('transaction_id', $data) && $data['transaction_id'] !== null) {
            $this->assertTransactionBelongsToUser($userId, (int) $data['transaction_id']);
        }

        return $this->receiptRepository->update($receipt, $data);
    }

    public function download(int $userId, int $receiptId): StreamedResponse
    {
        $receipt = $this->findOwned($userId, $receiptId);

        return $this->storage->download($receipt->file_path, $receipt->original_name);
    }

    public function delete(int $userId, int $receiptId): void
    {
        $receipt = $this->findOwned($userId, $receiptId);

        $this->storage->delete($receipt->file_path);
        $this->receiptRepository->delete($receipt);
    }

    private function assertTransactionBelongsToUser(int $userId, int $transactionId): void
    {
        $transaction = $this->transactionRepository->findById($transactionId);

        if ($transaction === null) {
            throw new NotFoundHttpException('Transação não encontrada.');
        }

        if ($transaction->user_id !== $userId) {
            throw new AccessDeniedHttpException('Você não tem permissão para vincular a esta transação.');
        }
    }
}
