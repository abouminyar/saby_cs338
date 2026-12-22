<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Device;
use App\Services\Devices\DeviceKeyService;
use PHPUnit\Framework\TestCase;

/** NFR-04: only a SHA-256 hash of the device key is stored, compared in constant time. */
final class DeviceKeyServiceTest extends TestCase
{
    public function test_generated_keys_are_long_and_unique(): void
    {
        $keys = new DeviceKeyService;

        $a = $keys->generate();
        $b = $keys->generate();

        $this->assertSame(40, strlen($a));
        $this->assertNotSame($a, $b);
    }

    public function test_hash_is_sha256_and_never_the_plain_key(): void
    {
        $hash = (new DeviceKeyService)->hash('secret-key');

        $this->assertSame(hash('sha256', 'secret-key'), $hash);
        $this->assertSame(64, strlen($hash));
        $this->assertStringNotContainsString('secret-key', $hash);
    }

    public function test_matches_only_the_right_key(): void
    {
        $keys = new DeviceKeyService;
        $device = new Device;
        $device->device_key_hash = $keys->hash('right-key');

        $this->assertTrue($keys->matches($device, 'right-key'));
        $this->assertFalse($keys->matches($device, 'wrong-key'));
        $this->assertFalse($keys->matches($device, ''));
    }
}
