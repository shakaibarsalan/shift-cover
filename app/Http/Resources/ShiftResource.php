<?php

namespace App\Http\Resources;

use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Shift */
class ShiftResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $timezone = $this->team->timezone;

        return [
            'id' => $this->id,
            'starts_at' => $this->starts_at->setTimezone($timezone)->toIso8601String(),
            'ends_at' => $this->ends_at->setTimezone($timezone)->toIso8601String(),
            'hours' => $this->span()->hours(),
            'skill' => $this->skill?->name,
            'needs_cover' => $this->when($this->relationLoaded('openRequest'), fn () => $this->openRequest !== null),
        ];
    }
}
