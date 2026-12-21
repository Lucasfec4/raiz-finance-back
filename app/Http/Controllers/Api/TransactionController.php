<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Http\Requests\Transaction\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $transactions = $this->transactionService->listForPeriod(
            userId: $request->user()->id,
            cycle: (string) $request->query('cycle', 'monthly'),
            date: $request->query('date'),
            filters: $request->only(['type', 'category_id']),
        );

        return TransactionResource::collection($transactions);
    }

    public function summary(Request $request): JsonResponse
    {
        $summary = $this->transactionService->summary(
            userId: $request->user()->id,
            cycle: (string) $request->query('cycle', 'monthly'),
            date: $request->query('date'),
            filters: $request->only(['type', 'category_id']),
        );

        return response()->json($summary, 200);
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = $this->transactionService->create(
            userId: $request->user()->id,
            data: $request->validated(),
        );

        return (new TransactionResource($transaction))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $transaction): TransactionResource
    {
        $found = $this->transactionService->findOwned(
            userId: $request->user()->id,
            transactionId: $transaction,
        );

        return new TransactionResource($found);
    }

    public function update(UpdateTransactionRequest $request, int $transaction): TransactionResource
    {
        $updated = $this->transactionService->update(
            userId: $request->user()->id,
            transactionId: $transaction,
            data: $request->validated(),
        );

        return new TransactionResource($updated);
    }

    public function destroy(Request $request, int $transaction): Response
    {
        $this->transactionService->delete(
            userId: $request->user()->id,
            transactionId: $transaction,
        );

        return response()->noContent();
    }
}
