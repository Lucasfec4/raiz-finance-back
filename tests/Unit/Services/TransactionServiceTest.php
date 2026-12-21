<?php

namespace Tests\Unit\Services;

use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Services\TransactionService;
use Carbon\Carbon;
use InvalidArgumentException;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class TransactionServiceTest extends TestCase
{
    private TransactionRepositoryInterface&MockInterface $transactionRepository;

    private CategoryRepositoryInterface&MockInterface $categoryRepository;

    private TransactionService $transactionService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transactionRepository = Mockery::mock(TransactionRepositoryInterface::class);
        $this->categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        $this->transactionService = new TransactionService(
            transactionRepository: $this->transactionRepository,
            categoryRepository: $this->categoryRepository,
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Mockery::close();

        parent::tearDown();
    }

    public function test_create_rejects_zero_or_negative_amount(): void
    {
        $this->transactionRepository->shouldNotReceive('create');

        $this->expectException(InvalidArgumentException::class);

        $this->transactionService->create(userId: 1, data: [
            'type' => 'expense',
            'amount' => 0,
            'description' => 'Teste inválido',
            'occurred_at' => '2026-12-21',
        ]);
    }

    public function test_create_rejects_negative_amount(): void
    {
        $this->transactionRepository->shouldNotReceive('create');

        $this->expectException(InvalidArgumentException::class);

        $this->transactionService->create(userId: 1, data: [
            'type' => 'income',
            'amount' => -50.25,
            'description' => 'Valor negativo',
            'occurred_at' => '2026-12-21',
        ]);
    }

    public function test_create_rejects_invalid_transaction_type(): void
    {
        $this->transactionRepository->shouldNotReceive('create');

        $this->expectException(InvalidArgumentException::class);

        $this->transactionService->create(userId: 1, data: [
            'type' => 'transfer',
            'amount' => 100.00,
            'description' => 'Tipo inválido',
            'occurred_at' => '2026-12-21',
        ]);
    }

    public function test_summary_calculates_total_income_minus_total_expense(): void
    {
        $userId = 1;
        $referenceDate = Carbon::create(2026, 12, 21);

        $this->transactionRepository
            ->shouldReceive('totalsForPeriod')
            ->once()
            ->withArgs(function (int $id, Carbon $start, Carbon $end, array $filters) use ($userId, $referenceDate): bool {
                return $id === $userId
                    && $start->equalTo($referenceDate->copy()->startOfMonth())
                    && $end->equalTo($referenceDate->copy()->endOfMonth());
            })
            ->andReturn([
                'total_entradas' => 5000.00,
                'total_gastos' => 1750.50,
            ]);

        $summary = $this->transactionService->summary(
            userId: $userId,
            cycle: 'monthly',
            date: '2026-12-21',
        );

        $this->assertEquals(5000.00, $summary['total_entradas']);
        $this->assertEquals(1750.50, $summary['total_gastos']);
        $this->assertEquals(3249.50, $summary['saldo']);
    }

    public function test_list_filters_by_weekly_cycle_using_occurred_at_range(): void
    {
        $referenceDate = Carbon::create(2026, 12, 21);

        $this->transactionRepository
            ->shouldReceive('findForPeriod')
            ->once()
            ->withArgs(function (int $userId, Carbon $start, Carbon $end, array $filters) use ($referenceDate): bool {
                return $userId === 1
                    && $start->equalTo($referenceDate->copy()->startOfWeek())
                    && $end->equalTo($referenceDate->copy()->endOfWeek());
            })
            ->andReturn([]);

        $result = $this->transactionService->listForPeriod(
            userId: 1,
            cycle: 'weekly',
            date: '2026-12-21',
        );

        $this->assertSame([], $result);
    }

    public function test_list_filters_by_monthly_cycle_using_occurred_at_range(): void
    {
        $referenceDate = Carbon::create(2026, 12, 21);

        $this->transactionRepository
            ->shouldReceive('findForPeriod')
            ->once()
            ->withArgs(function (int $userId, Carbon $start, Carbon $end, array $filters) use ($referenceDate): bool {
                return $userId === 1
                    && $start->equalTo($referenceDate->copy()->startOfMonth())
                    && $end->equalTo($referenceDate->copy()->endOfMonth());
            })
            ->andReturn([]);

        $result = $this->transactionService->listForPeriod(
            userId: 1,
            cycle: 'monthly',
            date: '2026-12-21',
        );

        $this->assertSame([], $result);
    }

    public function test_list_filters_by_annual_cycle_using_occurred_at_range(): void
    {
        $referenceDate = Carbon::create(2026, 12, 21);

        $this->transactionRepository
            ->shouldReceive('findForPeriod')
            ->once()
            ->withArgs(function (int $userId, Carbon $start, Carbon $end, array $filters) use ($referenceDate): bool {
                return $userId === 1
                    && $start->equalTo($referenceDate->copy()->startOfYear())
                    && $end->equalTo($referenceDate->copy()->endOfYear());
            })
            ->andReturn([]);

        $result = $this->transactionService->listForPeriod(
            userId: 1,
            cycle: 'annual',
            date: '2026-12-21',
        );

        $this->assertSame([], $result);
    }
}
