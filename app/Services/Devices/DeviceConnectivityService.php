<?php

declare(strict_types=1);

namespace App\Services\Devices;

use App\Models\Device;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository as Config;

/** FR-13: a device is "offline" once no clip arrived for the configured window (2 min). */
final class DeviceConnectivityService
{
    public function __construct(private readonly Config $config) {}

    public function isOnline(Device $device): bool
    {
        return $device->last_seen_at !== null
            && $device->last_seen_at->greaterThanOrEqualTo($this->onlineCutoff());
    }

    public function onlineCutoff(): CarbonImmutable
    {
        return CarbonImmutable::now()->subSeconds((int) $this->config->get('saby.offline_after_seconds', 120));
    }
}
