<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Munder" was the prototype's working name. Sensor units are now identified
 * as SABY-XXXXXX (firmware v4 migrates its stored identity the same way), so
 * rename existing codes while keeping the suffix and the device key hash.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rename('MUNDER-', 'SABY-');
    }

    public function down(): void
    {
        $this->rename('SABY-', 'MUNDER-');
    }

    private function rename(string $from, string $to): void
    {
        DB::table('devices')->where('device_code', 'like', $from.'%')->orderBy('id')->each(function (object $device) use ($from, $to): void {
            DB::table('devices')->where('id', $device->id)->update([
                'device_code' => $to.substr($device->device_code, strlen($from)),
            ]);
        });
    }
};
