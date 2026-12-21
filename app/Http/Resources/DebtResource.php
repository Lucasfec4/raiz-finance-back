<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DebtResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'type' => $this->type,
            'person_name' => $this->person_name,
            'description' => $this->description,
            'amount' => (float) $this->amount,
            'status' => $this->status,
            'due_date' => $this->due_date?->format('Y-m-d') ?? $this->due_date,
            'paid_at' => $this->paid_at?->toISOString(),
        ];
    }
}
