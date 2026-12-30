<?php

namespace App\Http\Resources;

use App\Models\CoverRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CoverRequest */
class CoverRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'asked_by' => $this->asker->name,
            'reason' => $this->reason,
            'covered_by' => $this->cover?->name,
            'shift' => ShiftResource::make($this->shift),
        ];
    }
}
