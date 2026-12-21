<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReceiptResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'transaction_id' => $this->transaction_id,
            'title' => $this->title,
            'file_path' => $this->file_path,
            'original_name' => $this->original_name,
            'file_type' => $this->file_type,
            'size_bytes' => $this->size_bytes,
            'issued_at' => $this->issued_at?->format('Y-m-d') ?? $this->issued_at,
        ];
    }
}
