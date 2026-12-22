<?php

declare(strict_types=1);

namespace App\Actions\Devices;

use App\Models\Device;
use App\Services\Devices\DeviceKeyService;

/**
 * Pre-registers a sensor unit and returns its plain key exactly once
 * (it is flashed into / configured for the device; only the hash is kept).
 */
final class RegisterDeviceAction
{
    public function __construct(private readonly DeviceKeyService $keys) {}

    /** @return array{device: Device, key: string} */
    public function execute(string $deviceCode, ?string $plainKey = null): array
    {
        $key = $plainKey ?? $this->keys->generate();

        $device = Device::query()->updateOrCreate(
            ['device_code' => $deviceCode],
            ['device_key_hash' => $this->keys->hash($key)],
        );

        return ['device' => $device, 'key' => $key];
    }
}
