<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'category_id' => $this->category_id,
            'type' => $this->type,
            'description' => $this->description,
            'amount' => (float) $this->amount,
            'occurred_at' => $this->occurred_at?->format('Y-m-d') ?? $this->occurred_at,
        ];
    }
}
