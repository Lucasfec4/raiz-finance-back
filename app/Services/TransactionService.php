<?php

namespace App\Services;

use App\Models\Transaction;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use Carbon\Carbon;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TransactionService
{
    public function __construct(
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, Transaction>
     */
    public function listForPeriod(int $userId, string $cycle = 'monthly', ?string $date = null, array $filters = []): array
    {
        [$start, $end] = $this->resolvePeriod($cycle, $date);

        return $this->transactionRepository->findForPeriod($userId, $start, $end, $filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total_entradas: float, total_gastos: float, saldo: float}
     */
    public function summary(int $userId, string $cycle = 'monthly', ?string $date = null, array $filters = []): array
    {
        [$start, $end] = $this->resolvePeriod($cycle, $date);

        $totals = $this->transactionRepository->totalsForPeriod($userId, $start, $end, $filters);
        $income = (float) $totals['total_entradas'];
        $expense = (float) $totals['total_gastos'];

        return [
            'total_entradas' => round($income, 2),
            'total_gastos' => round($expense, 2),
            'saldo' => round($income - $expense, 2),
        ];
    }

    public function findOwned(int $userId, int $transactionId): Transaction
    {
        $transaction = $this->transactionRepository->findById($transactionId);

        if ($transaction === null) {
            throw new NotFoundHttpException('Transação não encontrada.');
        }

        if ($transaction->user_id !== $userId) {
            throw new AccessDeniedHttpException('Você não tem permissão para acessar esta transação.');
        }

        return $transaction;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $userId, array $data): Transaction
    {
        $this->assertValidType($data['type'] ?? '');
        $this->assertPositiveAmount($data['amount'] ?? 0);

        if (! empty($data['category_id'])) {
            $this->assertUsableCategory($userId, (int) $data['category_id']);
        }

        return $this->transactionRepository->create([
            'user_id' => $userId,
            'category_id' => $data['category_id'] ?? null,
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
            'amount' => $data['amount'],
            'occurred_at' => $data['occurred_at'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $userId, int $transactionId, array $data): Transaction
    {
        $transaction = $this->findOwned($userId, $transactionId);

        if (array_key_exists('type', $data)) {
            $this->assertValidType($data['type']);
        }

        if (array_key_exists('amount', $data)) {
            $this->assertPositiveAmount($data['amount']);
        }

        if (! empty($data['category_id'])) {
            $this->assertUsableCategory($userId, (int) $data['category_id']);
        }

        return $this->transactionRepository->update($transaction, $data);
    }

    public function delete(int $userId, int $transactionId): void
    {
        $transaction = $this->findOwned($userId, $transactionId);

        $this->transactionRepository->delete($transaction);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriod(string $cycle, ?string $date): array
    {
        $reference = $date !== null ? Carbon::parse($date) : Carbon::now();

        return match ($cycle) {
            'weekly' => [$reference->copy()->startOfWeek(), $reference->copy()->endOfWeek()],
            'annual' => [$reference->copy()->startOfYear(), $reference->copy()->endOfYear()],
            'monthly' => [$reference->copy()->startOfMonth(), $reference->copy()->endOfMonth()],
            default => throw new InvalidArgumentException('Ciclo inválido. Use weekly, monthly ou annual.'),
        };
    }

    private function assertValidType(string $type): void
    {
        if (! in_array($type, ['expense', 'income'], true)) {
            throw new InvalidArgumentException('Tipo de transação inválido. Use expense ou income.');
        }
    }

    private function assertPositiveAmount(mixed $amount): void
    {
        if (! is_numeric($amount) || (float) $amount <= 0) {
            throw new InvalidArgumentException('O valor da transação deve ser maior que zero.');
        }
    }

    private function assertUsableCategory(int $userId, int $categoryId): void
    {
        $category = $this->categoryRepository->findById($categoryId);

        if ($category === null) {
            throw new NotFoundHttpException('Categoria não encontrada.');
        }

        if ($category->user_id !== null && $category->user_id !== $userId) {
            throw new AccessDeniedHttpException('Você não tem permissão para usar esta categoria.');
        }
    }
}
