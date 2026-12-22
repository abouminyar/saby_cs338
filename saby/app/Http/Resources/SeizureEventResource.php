<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SeizureEvent;
use App\Support\ArabicDateFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SeizureEvent */
final class SeizureEventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'child' => $this->whenLoaded('child', fn (): array => ['id' => $this->child->id, 'name' => $this->child->name]),
            'device_code' => $this->whenLoaded('device', fn (): ?string => $this->device?->device_code),
            'detected_at' => $this->detected_at->toIso8601String(),
            'date' => ArabicDateFormatter::date($this->detected_at),
            'time' => ArabicDateFormatter::time($this->detected_at),
            'relative' => ArabicDateFormatter::relative($this->detected_at),
            'confidence' => (float) $this->confidence_score,
            'note' => $this->note,
            'note_url' => route('parent.seizures.note', $this->resource),
        ];
    }
}
