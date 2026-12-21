<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Receipt\StoreReceiptRequest;
use App\Http\Requests\Receipt\UpdateReceiptRequest;
use App\Http\Resources\ReceiptResource;
use App\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReceiptController extends Controller
{
    public function __construct(
        private readonly ReceiptService $receiptService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $receipts = $this->receiptService->listForUser($request->user()->id);

        return ReceiptResource::collection($receipts);
    }

    public function store(StoreReceiptRequest $request): JsonResponse
    {
        $receipt = $this->receiptService->upload(
            userId: $request->user()->id,
            file: $request->file('file'),
            data: $request->validated(),
        );

        return (new ReceiptResource($receipt))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $receipt): ReceiptResource
    {
        $found = $this->receiptService->findOwned(
            userId: $request->user()->id,
            receiptId: $receipt,
        );

        return new ReceiptResource($found);
    }

    public function update(UpdateReceiptRequest $request, int $receipt): ReceiptResource
    {
        $updated = $this->receiptService->update(
            userId: $request->user()->id,
            receiptId: $receipt,
            data: $request->validated(),
        );

        return new ReceiptResource($updated);
    }

    public function download(Request $request, int $receipt): StreamedResponse
    {
        return $this->receiptService->download(
            userId: $request->user()->id,
            receiptId: $receipt,
        );
    }

    public function destroy(Request $request, int $receipt): Response
    {
        $this->receiptService->delete(
            userId: $request->user()->id,
            receiptId: $receipt,
        );

        return response()->noContent();
    }
}
