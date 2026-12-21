<?php

namespace Tests\Unit\Services;

use App\Models\Receipt;
use App\Models\Transaction;
use App\Repositories\Contracts\ReceiptRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Services\ReceiptService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Mockery;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

class ReceiptServiceTest extends TestCase
{
    private ReceiptRepositoryInterface&MockInterface $receiptRepository;

    private TransactionRepositoryInterface&MockInterface $transactionRepository;

    private Filesystem&MockInterface $storage;

    private ReceiptService $receiptService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->receiptRepository = Mockery::mock(ReceiptRepositoryInterface::class);
        $this->transactionRepository = Mockery::mock(TransactionRepositoryInterface::class);
        $this->storage = Mockery::mock(Filesystem::class);
        $this->receiptService = new ReceiptService(
            receiptRepository: $this->receiptRepository,
            transactionRepository: $this->transactionRepository,
            storage: $this->storage,
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_upload_denies_linking_to_another_users_transaction(): void
    {
        $foreignTransaction = (new Transaction)->forceFill(['user_id' => 99, 'type' => 'expense']);
        $foreignTransaction->id = 50;

        $this->transactionRepository
            ->shouldReceive('findById')
            ->once()
            ->with(50)
            ->andReturn($foreignTransaction);

        $this->storage->shouldNotReceive('putFile');
        $this->receiptRepository->shouldNotReceive('create');

        $this->expectException(AccessDeniedHttpException::class);

        $this->receiptService->upload(
            userId: 1,
            file: UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
            data: ['transaction_id' => 50, 'issued_at' => '2026-12-20'],
        );
    }

    public function test_upload_stores_file_and_persists_metadata_when_transaction_belongs_to_user(): void
    {
        $ownTransaction = (new Transaction)->forceFill(['user_id' => 1, 'type' => 'expense']);
        $ownTransaction->id = 7;
        $file = UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf');

        $this->transactionRepository
            ->shouldReceive('findById')
            ->once()
            ->with(7)
            ->andReturn($ownTransaction);

        $this->storage
            ->shouldReceive('putFile')
            ->once()
            ->andReturn('receipts/1/stored-nota.pdf');

        $this->receiptRepository
            ->shouldReceive('create')
            ->once()
            ->withArgs(function (array $data): bool {
                return $data['user_id'] === 1
                    && $data['transaction_id'] === 7
                    && $data['file_path'] === 'receipts/1/stored-nota.pdf'
                    && $data['original_name'] === 'nota.pdf'
                    && $data['size_bytes'] > 0
                    && $data['issued_at'] === '2026-12-20';
            })
            ->andReturnUsing(fn (array $data): Receipt => (new Receipt)->forceFill($data));

        $receipt = $this->receiptService->upload(
            userId: 1,
            file: $file,
            data: ['transaction_id' => 7, 'issued_at' => '2026-12-20'],
        );

        $this->assertSame('receipts/1/stored-nota.pdf', $receipt->file_path);
    }

    public function test_upload_without_transaction_does_not_query_transactions(): void
    {
        $this->transactionRepository->shouldNotReceive('findById');

        $this->storage
            ->shouldReceive('putFile')
            ->once()
            ->andReturn('receipts/1/avulso.png');

        $this->receiptRepository
            ->shouldReceive('create')
            ->once()
            ->withArgs(fn (array $data): bool => $data['user_id'] === 1 && $data['transaction_id'] === null)
            ->andReturnUsing(fn (array $data): Receipt => (new Receipt)->forceFill($data));

        $receipt = $this->receiptService->upload(
            userId: 1,
            file: UploadedFile::fake()->create('avulso.png', 50, 'image/png'),
            data: ['issued_at' => '2026-12-20'],
        );

        $this->assertNull($receipt->transaction_id);
    }

    public function test_delete_removes_physical_file_from_storage_and_record_from_repository(): void
    {
        $receipt = (new Receipt)->forceFill([
            'user_id' => 1,
            'file_path' => 'receipts/1/nota.pdf',
            'original_name' => 'nota.pdf',
        ]);
        $receipt->id = 15;

        $this->receiptRepository
            ->shouldReceive('findById')
            ->once()
            ->with(15)
            ->andReturn($receipt);

        $this->storage
            ->shouldReceive('delete')
            ->once()
            ->with('receipts/1/nota.pdf')
            ->andReturnTrue();

        $this->receiptRepository
            ->shouldReceive('delete')
            ->once()
            ->with($receipt);

        $this->receiptService->delete(userId: 1, receiptId: 15);

        $this->assertTrue(true);
    }

    public function test_delete_denies_another_users_receipt_and_keeps_file(): void
    {
        $receipt = (new Receipt)->forceFill([
            'user_id' => 99,
            'file_path' => 'receipts/99/privado.pdf',
        ]);
        $receipt->id = 16;

        $this->receiptRepository
            ->shouldReceive('findById')
            ->once()
            ->with(16)
            ->andReturn($receipt);

        $this->storage->shouldNotReceive('delete');
        $this->receiptRepository->shouldNotReceive('delete');

        $this->expectException(AccessDeniedHttpException::class);

        $this->receiptService->delete(userId: 1, receiptId: 16);
    }

    public function test_update_updates_receipt_metadata_for_owner(): void
    {
        $receipt = (new Receipt)->forceFill([
            'user_id' => 1,
            'transaction_id' => null,
            'title' => 'Antigo',
            'issued_at' => '2026-12-10',
        ]);
        $receipt->id = 20;

        $ownTransaction = (new Transaction)->forceFill(['user_id' => 1, 'type' => 'expense']);
        $ownTransaction->id = 9;

        $this->receiptRepository
            ->shouldReceive('findById')
            ->once()
            ->with(20)
            ->andReturn($receipt);

        $this->transactionRepository
            ->shouldReceive('findById')
            ->once()
            ->with(9)
            ->andReturn($ownTransaction);

        $this->receiptRepository
            ->shouldReceive('update')
            ->once()
            ->with($receipt, [
                'title' => 'Nota atualizada',
                'transaction_id' => 9,
                'issued_at' => '2026-12-21',
            ])
            ->andReturnUsing(fn (Receipt $target, array $data): Receipt => $target->forceFill($data));

        $updated = $this->receiptService->update(
            userId: 1,
            receiptId: 20,
            data: [
                'title' => 'Nota atualizada',
                'transaction_id' => 9,
                'issued_at' => '2026-12-21',
            ],
        );

        $this->assertSame('Nota atualizada', $updated->title);
        $this->assertSame(9, $updated->transaction_id);
        $this->assertSame('2026-12-21', $updated->issued_at->format('Y-m-d'));
    }

    public function test_update_denies_modifying_another_users_receipt(): void
    {
        $receipt = (new Receipt)->forceFill([
            'user_id' => 99,
            'title' => 'Privado',
        ]);
        $receipt->id = 21;

        $this->receiptRepository
            ->shouldReceive('findById')
            ->once()
            ->with(21)
            ->andReturn($receipt);

        $this->receiptRepository->shouldNotReceive('update');

        $this->expectException(AccessDeniedHttpException::class);

        $this->receiptService->update(userId: 1, receiptId: 21, data: ['title' => 'Invasão']);
    }

    public function test_update_denies_linking_to_another_users_transaction(): void
    {
        $receipt = (new Receipt)->forceFill([
            'user_id' => 1,
            'transaction_id' => null,
            'title' => 'Minha nota',
        ]);
        $receipt->id = 22;

        $foreignTransaction = (new Transaction)->forceFill(['user_id' => 99, 'type' => 'expense']);
        $foreignTransaction->id = 60;

        $this->receiptRepository
            ->shouldReceive('findById')
            ->once()
            ->with(22)
            ->andReturn($receipt);

        $this->transactionRepository
            ->shouldReceive('findById')
            ->once()
            ->with(60)
            ->andReturn($foreignTransaction);

        $this->receiptRepository->shouldNotReceive('update');

        $this->expectException(AccessDeniedHttpException::class);

        $this->receiptService->update(userId: 1, receiptId: 22, data: ['transaction_id' => 60]);
    }
}
