<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Devices\RegisterDeviceAction;
use App\Models\Device;
use Illuminate\Database\Seeder;

/**
 * Pre-registers sensor units. The real unit attached to this Mac
 * (SABY_DEVICE_CODE) uses SABY_DEVICE_KEY so the bridge can authenticate.
 */
class DeviceSeeder extends Seeder
{
    public function run(RegisterDeviceAction $register): void
    {
        $attached = (string) config('saby.device.code');
        $codes = array_filter(['DEV-1001', 'DEV-1002', $attached]);

        foreach ($codes as $code) {
            if (Device::query()->where('device_code', $code)->exists()) {
                continue;
            }

            $presetKey = $code === $attached ? config('saby.device.key') : null;
            $result = $register->execute($code, $presetKey ? (string) $presetKey : null);

            $this->command?->info("{$code}  key: {$result['key']}");
        }
    }
}
