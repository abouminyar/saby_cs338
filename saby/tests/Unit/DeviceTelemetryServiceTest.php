<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Device;
use App\Services\Devices\DeviceTelemetryService;
use App\Support\BridgeMessages;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeMacBridge;

/** Guards every bridge command: it must target the unit attached to this Mac. */
final class DeviceTelemetryServiceTest extends TestCase
{
    private function service(FakeMacBridge $bridge): DeviceTelemetryService
    {
        return new DeviceTelemetryService($bridge, new CacheRepository(new ArrayStore));
    }

    private function device(string $code): Device
    {
        $device = new Device;
        $device->device_code = $code;

        return $device;
    }

    public function test_unreachable_bridge_blocks_every_command(): void
    {
        $service = $this->service(FakeMacBridge::unreachable());

        $this->assertSame(BridgeMessages::UNREACHABLE, $service->commandBlocker($this->device('SABY-8C82B6')));
        $this->assertSame(BridgeMessages::UNREACHABLE, $service->commandBlocker($this->device('SABY-8C82B6'), requireUsb: true));
        $this->assertNull($service->forDevice($this->device('SABY-8C82B6')));
    }

    public function test_attached_device_is_allowed(): void
    {
        $service = $this->service(new FakeMacBridge('SABY-8C82B6'));

        $this->assertNull($service->commandBlocker($this->device('SABY-8C82B6')));
        $this->assertNotNull($service->forDevice($this->device('SABY-8C82B6')));
    }

    public function test_tc17_another_attached_unit_is_named(): void
    {
        $service = $this->service(new FakeMacBridge('SABY-8C82B6'));

        $this->assertSame(
            'الجهاز المتصل بهذا الحاسوب هو SABY-8C82B6 وليس DEV-1002.',
            $service->commandBlocker($this->device('DEV-1002')),
        );
        $this->assertNull($service->forDevice($this->device('DEV-1002')));
    }

    public function test_bridge_without_a_unit(): void
    {
        $service = $this->service(new FakeMacBridge(''));

        $this->assertSame(BridgeMessages::NO_DEVICE_ATTACHED, $service->commandBlocker($this->device('DEV-1002')));
    }

    public function test_tc16_wifi_needs_usb(): void
    {
        $wifiOnly = $this->service(new FakeMacBridge('SABY-8C82B6', usb: false));
        $usb = $this->service(new FakeMacBridge('SABY-8C82B6', usb: true));

        $this->assertSame('وصّل SABY-8C82B6 بهذا الحاسوب عبر USB أولًا.', $wifiOnly->commandBlocker($this->device('SABY-8C82B6'), requireUsb: true));
        $this->assertNull($usb->commandBlocker($this->device('SABY-8C82B6'), requireUsb: true));
    }

    public function test_telemetry_is_shared_for_one_second(): void
    {
        $bridge = new FakeMacBridge('SABY-8C82B6');
        $service = $this->service($bridge);

        $first = $service->current();
        $bridge->attachedCode = 'DEV-1002';

        $this->assertSame($first, $service->current());
        $service->forget();
        $this->assertSame('DEV-1002', $service->current()->deviceCode);
    }
}
