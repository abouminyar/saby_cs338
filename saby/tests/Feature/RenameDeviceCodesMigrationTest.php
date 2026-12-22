<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Units registered under the prototype name MUNDER-XXXXXX become SABY-XXXXXX, keeping suffix and key. */
final class RenameDeviceCodesMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_codes_are_renamed_and_rollback_restores_them(): void
    {
        $migration = require database_path('migrations/2026_12_06_000002_rename_munder_device_codes.php');
        $keyHash = hash('sha256', 'unit-key');
        DB::table('devices')->insert([
            ['device_code' => 'MUNDER-8C82B6', 'device_key_hash' => $keyHash],
            ['device_code' => 'DEV-1001', 'device_key_hash' => hash('sha256', 'other')],
        ]);
        $code = fn (string $prefix): ?string => DB::table('devices')->where('device_code', 'like', $prefix.'%')->value('device_code');

        $migration->up();

        $this->assertSame('SABY-8C82B6', $code('SABY-'));
        $this->assertNull($code('MUNDER-'));
        $this->assertSame($keyHash, DB::table('devices')->where('device_code', 'SABY-8C82B6')->value('device_key_hash'));
        $this->assertSame('DEV-1001', $code('DEV-'));

        $migration->down();

        $this->assertSame('MUNDER-8C82B6', $code('MUNDER-'));
        $this->assertNull($code('SABY-'));
        $this->assertSame('DEV-1001', $code('DEV-'));
    }
}
