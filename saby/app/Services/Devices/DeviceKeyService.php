<?php

declare(strict_types=1);

namespace App\Services\Devices;

use App\Models\Device;
use Illuminate\Support\Str;

/** Device identity keys (NFR-04): only a SHA-256 hash is stored. */
final class DeviceKeyService
{
    public function generate(): string
    {
        return Str::random(40);
    }

    public function hash(string $plainKey): string
    {
        return hash('sha256', $plainKey);
    }

    public function matches(Device $device, string $plainKey): bool
    {
        return hash_equals($device->device_key_hash, $this->hash($plainKey));
    }
}
