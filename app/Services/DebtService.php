<?php

namespace App\Services;

use App\Models\Debt;
use App\Repositories\Contracts\DebtRepositoryInterface;
use Carbon\Carbon;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class DebtService
{
    public function __construct(
        private readonly DebtRepositoryInterface $debtRepository,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, Debt>
     */
    public function listForUser(int $userId, array $filters = []): array
    {
        return $this->debtRepository->filterForUser($userId, $filters);
    }

    public function findOwned(int $userId, int $debtId): Debt
    {
        $debt = $this->debtRepository->findById($debtId);

        if ($debt === null) {
            throw new NotFoundHttpException('Dívida não encontrada.');
        }

        if ($debt->user_id !== $userId) {
            throw new AccessDeniedHttpException('Você não tem permissão para acessar esta dívida.');
        }

        return $debt;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $userId, array $data): Debt
    {
        $this->assertValidType((string) ($data['type'] ?? ''));
        $this->assertPositiveAmount($data['amount'] ?? 0);

        return $this->debtRepository->create([
            'user_id' => $userId,
            'type' => $data['type'],
            'person_name' => $data['person_name'],
            'description' => $data['description'] ?? null,
            'amount' => $data['amount'],
            'status' => 'pending',
            'due_date' => $data['due_date'] ?? null,
            'paid_at' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $userId, int $debtId, array $data): Debt
    {
        $debt = $this->findOwned($userId, $debtId);

        if (array_key_exists('type', $data)) {
            $this->assertValidType((string) $data['type']);
        }

        if (array_key_exists('amount', $data)) {
            $this->assertPositiveAmount($data['amount']);
        }

        unset($data['status'], $data['paid_at']);

        return $this->debtRepository->update($debt, $data);
    }

    public function updateStatus(int $userId, int $debtId, string $status): Debt
    {
        if (! in_array($status, ['pending', 'paid'], true)) {
            throw new InvalidArgumentException('Status inválido. Use pending ou paid.');
        }

        $debt = $this->findOwned($userId, $debtId);

        return $this->debtRepository->update($debt, [
            'status' => $status,
            'paid_at' => $status === 'paid' ? Carbon::now() : null,
        ]);
    }

    public function delete(int $userId, int $debtId): void
    {
        $debt = $this->findOwned($userId, $debtId);

        $this->debtRepository->delete($debt);
    }

    private function assertValidType(string $type): void
    {
        if (! in_array($type, ['payable', 'receivable'], true)) {
            throw new InvalidArgumentException('Tipo de dívida inválido. Use payable ou receivable.');
        }
    }

    private function assertPositiveAmount(mixed $amount): void
    {
        if (! is_numeric($amount) || (float) $amount <= 0) {
            throw new InvalidArgumentException('O valor da dívida deve ser maior que zero.');
        }
    }
}
