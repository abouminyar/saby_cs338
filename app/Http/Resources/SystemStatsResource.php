<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\SystemStatsData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property SystemStatsData $resource */
final class SystemStatsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $stats = $this->resource;

        return [
            'parents' => $stats->parents,
            'children' => $stats->children,
            'devices' => $stats->devices,
            'online_devices' => $stats->onlineDevices,
            'seizures' => $stats->seizures,
        ];
    }
}
