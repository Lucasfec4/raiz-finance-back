<?php

namespace Tests\Unit\Services;

use App\Models\Debt;
use App\Repositories\Contracts\DebtRepositoryInterface;
use App\Services\DebtService;
use Carbon\Carbon;
use InvalidArgumentException;
use Mockery;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

class DebtServiceTest extends TestCase
{
    private DebtRepositoryInterface&MockInterface $debtRepository;

    private DebtService $debtService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->debtRepository = Mockery::mock(DebtRepositoryInterface::class);
        $this->debtService = new DebtService(
            debtRepository: $this->debtRepository,
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Mockery::close();

        parent::tearDown();
    }

    public function test_create_rejects_zero_amount(): void
    {
        $this->debtRepository->shouldNotReceive('create');

        $this->expectException(InvalidArgumentException::class);

        $this->debtService->create(userId: 1, data: [
            'type' => 'payable',
            'person_name' => 'João',
            'amount' => 0,
            'due_date' => '2026-12-30',
        ]);
    }

    public function test_create_rejects_negative_amount(): void
    {
        $this->debtRepository->shouldNotReceive('create');

        $this->expectException(InvalidArgumentException::class);

        $this->debtService->create(userId: 1, data: [
            'type' => 'receivable',
            'person_name' => 'Maria',
            'amount' => -100.00,
            'due_date' => '2026-12-30',
        ]);
    }

    public function test_create_rejects_invalid_type(): void
    {
        $this->debtRepository->shouldNotReceive('create');

        $this->expectException(InvalidArgumentException::class);

        $this->debtService->create(userId: 1, data: [
            'type' => 'donation',
            'person_name' => 'Carlos',
            'amount' => 100.00,
            'due_date' => '2026-12-30',
        ]);
    }

    public function test_create_always_starts_as_pending_even_if_payload_says_paid(): void
    {
        $this->debtRepository
            ->shouldReceive('create')
            ->once()
            ->withArgs(function (array $data): bool {
                return $data['user_id'] === 1
                    && $data['status'] === 'pending'
                    && ($data['paid_at'] ?? null) === null;
            })
            ->andReturnUsing(fn (array $data): Debt => (new Debt)->forceFill($data));

        $debt = $this->debtService->create(userId: 1, data: [
            'type' => 'payable',
            'person_name' => 'João',
            'amount' => 250.00,
            'due_date' => '2026-12-30',
            'status' => 'paid',
            'paid_at' => '2026-12-01',
        ]);

        $this->assertSame('pending', $debt->status);
        $this->assertNull($debt->paid_at);
    }

    public function test_update_status_to_paid_fills_paid_at_with_current_time(): void
    {
        $now = Carbon::create(2026, 12, 21, 12, 0, 0);
        Carbon::setTestNow($now);

        $debt = $this->makeDebt(id: 1, userId: 1, status: 'pending');

        $this->debtRepository
            ->shouldReceive('findById')
            ->once()
            ->with(1)
            ->andReturn($debt);

        $this->debtRepository
            ->shouldReceive('update')
            ->once()
            ->withArgs(function (Debt $target, array $data) use ($debt, $now): bool {
                return $target === $debt
                    && $data['status'] === 'paid'
                    && Carbon::parse($data['paid_at'])->equalTo($now);
            })
            ->andReturnUsing(fn (Debt $target, array $data): Debt => $target->forceFill($data));

        $result = $this->debtService->updateStatus(userId: 1, debtId: 1, status: 'paid');

        $this->assertSame('paid', $result->status);
        $this->assertNotNull($result->paid_at);
    }

    public function test_update_status_back_to_pending_clears_paid_at(): void
    {
        $debt = $this->makeDebt(id: 2, userId: 1, status: 'paid', paidAt: '2026-12-10 10:00:00');

        $this->debtRepository
            ->shouldReceive('findById')
            ->once()
            ->with(2)
            ->andReturn($debt);

        $this->debtRepository
            ->shouldReceive('update')
            ->once()
            ->withArgs(function (Debt $target, array $data): bool {
                return $data['status'] === 'pending'
                    && array_key_exists('paid_at', $data)
                    && $data['paid_at'] === null;
            })
            ->andReturnUsing(fn (Debt $target, array $data): Debt => $target->forceFill($data));

        $result = $this->debtService->updateStatus(userId: 1, debtId: 2, status: 'pending');

        $this->assertSame('pending', $result->status);
        $this->assertNull($result->paid_at);
    }

    public function test_update_status_rejects_invalid_status(): void
    {
        $this->debtRepository->shouldNotReceive('update');

        $this->expectException(InvalidArgumentException::class);

        $this->debtService->updateStatus(userId: 1, debtId: 3, status: 'overdue');
    }

    public function test_update_status_denies_another_users_debt(): void
    {
        $debt = $this->makeDebt(id: 4, userId: 99, status: 'pending');

        $this->debtRepository
            ->shouldReceive('findById')
            ->once()
            ->with(4)
            ->andReturn($debt);

        $this->debtRepository->shouldNotReceive('update');

        $this->expectException(AccessDeniedHttpException::class);

        $this->debtService->updateStatus(userId: 1, debtId: 4, status: 'paid');
    }

    public function test_listing_overdue_debts_never_changes_status_automatically(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 21));

        $overdueDebt = $this->makeDebt(id: 5, userId: 1, status: 'pending', dueDate: '2026-11-01');

        $this->debtRepository
            ->shouldReceive('filterForUser')
            ->once()
            ->with(1, ['status' => 'pending'])
            ->andReturn([$overdueDebt]);

        $this->debtRepository->shouldNotReceive('update');

        $result = $this->debtService->listForUser(userId: 1, filters: ['status' => 'pending']);

        $this->assertSame('pending', $result[0]->status);
    }

    private function makeDebt(
        int $id,
        int $userId,
        string $status,
        ?string $paidAt = null,
        string $dueDate = '2026-12-30',
    ): Debt {
        $debt = (new Debt)->forceFill([
            'user_id' => $userId,
            'type' => 'payable',
            'person_name' => 'João',
            'amount' => 250.00,
            'status' => $status,
            'due_date' => $dueDate,
            'paid_at' => $paidAt,
        ]);
        $debt->id = $id;

        return $debt;
    }
}
