<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Debt\IndexDebtRequest;
use App\Http\Requests\Debt\StoreDebtRequest;
use App\Http\Requests\Debt\UpdateDebtRequest;
use App\Http\Requests\Debt\UpdateDebtStatusRequest;
use App\Http\Resources\DebtResource;
use App\Services\DebtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DebtController extends Controller
{
    public function __construct(
        private readonly DebtService $debtService,
    ) {}

    public function index(IndexDebtRequest $request): AnonymousResourceCollection
    {
        $debts = $this->debtService->listForUser(
            userId: $request->user()->id,
            filters: $request->validated(),
        );

        return DebtResource::collection($debts);
    }

    public function store(StoreDebtRequest $request): JsonResponse
    {
        $debt = $this->debtService->create(
            userId: $request->user()->id,
            data: $request->validated(),
        );

        return (new DebtResource($debt))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $debt): DebtResource
    {
        $found = $this->debtService->findOwned(
            userId: $request->user()->id,
            debtId: $debt,
        );

        return new DebtResource($found);
    }

    public function update(UpdateDebtRequest $request, int $debt): DebtResource
    {
        $updated = $this->debtService->update(
            userId: $request->user()->id,
            debtId: $debt,
            data: $request->validated(),
        );

        return new DebtResource($updated);
    }

    public function updateStatus(UpdateDebtStatusRequest $request, int $debt): DebtResource
    {
        $updated = $this->debtService->updateStatus(
            userId: $request->user()->id,
            debtId: $debt,
            status: $request->validated('status'),
        );

        return new DebtResource($updated);
    }

    public function destroy(Request $request, int $debt): Response
    {
        $this->debtService->delete(
            userId: $request->user()->id,
            debtId: $debt,
        );

        return response()->noContent();
    }
}
