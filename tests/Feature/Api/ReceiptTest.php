<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_receipt_routes_require_sanctum_authentication(): void
    {
        $this->getJson('/api/receipts')->assertUnauthorized();
        $this->postJson('/api/receipts', [])->assertUnauthorized();
        $this->getJson('/api/receipts/1')->assertUnauthorized();
        $this->putJson('/api/receipts/1', [])->assertUnauthorized();
        $this->getJson('/api/receipts/1/download')->assertUnauthorized();
        $this->deleteJson('/api/receipts/1')->assertUnauthorized();
    }

    public function test_receipt_routes_reject_invalid_bearer_token(): void
    {
        $this->withHeader('Authorization', 'Bearer token-invalido')
            ->getJson('/api/receipts')
            ->assertUnauthorized();
    }

    public function test_user_can_upload_allowed_file_types_and_metadata_is_persisted(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $files = [
            UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->image('foto.jpg'),
            UploadedFile::fake()->image('foto.jpeg'),
            UploadedFile::fake()->image('print.png'),
        ];

        foreach ($files as $file) {
            $response = $this->withHeader('Accept', 'application/json')
                ->post('/api/receipts', [
                    'file' => $file,
                    'issued_at' => '2026-12-20',
                ]);

            $response->assertCreated()
                ->assertJsonPath('data.original_name', $file->getClientOriginalName());

            $filePath = DB::table('receipts')->where('id', $response->json('data.id'))->value('file_path');

            $this->assertNotNull($filePath);
            Storage::disk('local')->assertExists($filePath);
        }

        $this->assertSame(4, DB::table('receipts')->where('user_id', $user->id)->count());
    }

    public function test_upload_can_link_receipt_to_own_transaction(): void
    {
        $user = User::factory()->create();
        $transactionId = $this->insertTransaction($user->id);
        Sanctum::actingAs($user);

        $this->withHeader('Accept', 'application/json')
            ->post('/api/receipts', [
                'file' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
                'transaction_id' => $transactionId,
                'issued_at' => '2026-12-20',
            ])
            ->assertCreated()
            ->assertJsonPath('data.transaction_id', $transactionId);
    }

    public function test_upload_rejects_file_types_outside_pdf_jpg_jpeg_png(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $invalidFiles = [
            UploadedFile::fake()->create('programa.exe', 10, 'application/x-msdownload'),
            UploadedFile::fake()->create('texto.txt', 10, 'text/plain'),
            UploadedFile::fake()->create('planilha.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ];

        foreach ($invalidFiles as $file) {
            $this->withHeader('Accept', 'application/json')
                ->post('/api/receipts', ['file' => $file, 'issued_at' => '2026-12-20'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['file']);
        }

        $this->assertSame(0, DB::table('receipts')->count());
    }

    public function test_upload_rejects_file_larger_than_five_megabytes(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->withHeader('Accept', 'application/json')
            ->post('/api/receipts', [
                'file' => UploadedFile::fake()->create('grande.pdf', 5121, 'application/pdf'),
                'issued_at' => '2026-12-20',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_upload_rejects_missing_file(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/receipts', ['issued_at' => '2026-12-20'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_upload_denies_linking_to_another_users_transaction(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $transactionBId = $this->insertTransaction($userB->id);
        Sanctum::actingAs($userA);

        $this->withHeader('Accept', 'application/json')
            ->post('/api/receipts', [
                'file' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
                'transaction_id' => $transactionBId,
                'issued_at' => '2026-12-20',
            ])
            ->assertForbidden();

        $this->assertSame(0, DB::table('receipts')->count());
    }

    public function test_index_lists_only_the_authenticated_users_receipts(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $this->insertReceipt($userA->id, 'minha.pdf');
        $this->insertReceipt($userB->id, 'alheia.pdf');
        Sanctum::actingAs($userA);

        $this->getJson('/api/receipts')
            ->assertOk()
            ->assertJsonFragment(['original_name' => 'minha.pdf'])
            ->assertJsonMissing(['original_name' => 'alheia.pdf']);
    }

    public function test_user_can_view_and_download_own_receipt(): void
    {
        $user = User::factory()->create();
        $receiptId = $this->insertReceipt($user->id, 'nota.pdf');
        Sanctum::actingAs($user);

        $this->getJson("/api/receipts/{$receiptId}")
            ->assertOk()
            ->assertJsonPath('data.id', $receiptId)
            ->assertJsonPath('data.original_name', 'nota.pdf');

        $this->get("/api/receipts/{$receiptId}/download")
            ->assertOk()
            ->assertDownload('nota.pdf');
    }

    public function test_user_cannot_view_download_or_delete_another_users_receipt(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $receiptBId = $this->insertReceipt($userB->id, 'privada.pdf');
        $filePath = DB::table('receipts')->where('id', $receiptBId)->value('file_path');
        Sanctum::actingAs($userA);

        $this->getJson("/api/receipts/{$receiptBId}")->assertForbidden();
        $this->getJson("/api/receipts/{$receiptBId}/download")->assertForbidden();
        $this->deleteJson("/api/receipts/{$receiptBId}")->assertForbidden();

        $this->assertDatabaseHas('receipts', ['id' => $receiptBId]);
        Storage::disk('local')->assertExists($filePath);
    }

    public function test_delete_removes_record_and_physical_file(): void
    {
        $user = User::factory()->create();
        $receiptId = $this->insertReceipt($user->id, 'nota.pdf');
        $filePath = DB::table('receipts')->where('id', $receiptId)->value('file_path');
        Sanctum::actingAs($user);

        Storage::disk('local')->assertExists($filePath);

        $this->deleteJson("/api/receipts/{$receiptId}")->assertNoContent();

        $this->assertDatabaseMissing('receipts', ['id' => $receiptId]);
        Storage::disk('local')->assertMissing($filePath);
    }

    public function test_user_can_update_own_receipt_metadata(): void
    {
        $user = User::factory()->create();
        $receiptId = $this->insertReceipt($user->id, 'nota.pdf');
        $transactionId = $this->insertTransaction($user->id);
        Sanctum::actingAs($user);

        $this->putJson("/api/receipts/{$receiptId}", [
            'title' => 'Comprovante Mercado',
            'transaction_id' => $transactionId,
            'issued_at' => '2026-12-21',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Comprovante Mercado')
            ->assertJsonPath('data.transaction_id', $transactionId)
            ->assertJsonPath('data.issued_at', '2026-12-21');

        $this->assertDatabaseHas('receipts', [
            'id' => $receiptId,
            'title' => 'Comprovante Mercado',
            'transaction_id' => $transactionId,
            'issued_at' => '2026-12-21',
        ]);
    }

    public function test_user_cannot_update_another_users_receipt(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $receiptBId = $this->insertReceipt($userB->id, 'privada.pdf');
        Sanctum::actingAs($userA);

        $this->putJson("/api/receipts/{$receiptBId}", [
            'title' => 'Alterado por A',
        ])->assertForbidden();
    }

    public function test_update_denies_linking_to_another_users_transaction(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $receiptAId = $this->insertReceipt($userA->id, 'minha.pdf');
        $transactionBId = $this->insertTransaction($userB->id);
        Sanctum::actingAs($userA);

        $this->putJson("/api/receipts/{$receiptAId}", [
            'transaction_id' => $transactionBId,
        ])->assertForbidden();
    }

    private function insertReceipt(int $userId, string $originalName): int
    {
        $filePath = "receipts/{$userId}/".uniqid().'-'.$originalName;
        Storage::disk('local')->put($filePath, 'conteudo-do-comprovante');

        return DB::table('receipts')->insertGetId([
            'user_id' => $userId,
            'transaction_id' => null,
            'file_path' => $filePath,
            'original_name' => $originalName,
            'file_type' => 'application/pdf',
            'size_bytes' => 1024,
            'issued_at' => '2026-12-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertTransaction(int $userId): int
    {
        return DB::table('transactions')->insertGetId([
            'user_id' => $userId,
            'category_id' => null,
            'type' => 'expense',
            'description' => 'Compra com comprovante',
            'amount' => 120.00,
            'occurred_at' => '2026-12-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
