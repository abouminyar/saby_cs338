<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Device;
use App\Services\Devices\DeviceConnectivityService;
use App\Support\ArabicDateFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Device */
final class DeviceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->device_code,
            'online' => app(DeviceConnectivityService::class)->isOnline($this->resource),
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'last_seen_relative' => ArabicDateFormatter::relative($this->last_seen_at) ?? 'لم يرسل بعد',
            'last_label' => $this->last_label?->value,
            'last_label_text' => $this->last_label?->label(),
            'last_confidence' => $this->last_confidence !== null ? (float) $this->last_confidence : null,
            'child' => $this->child?->name,
            'parent' => $this->child?->user?->name,
            'seizures_count' => (int) ($this->seizure_events_count ?? 0),
        ];
    }
}
