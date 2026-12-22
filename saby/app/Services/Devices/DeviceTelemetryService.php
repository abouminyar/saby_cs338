<?php

declare(strict_types=1);

namespace App\Services\Devices;

use App\DTOs\DeviceTelemetryData;
use App\Models\Device;
use App\Services\MacBridge\Contracts\MacBridgeGateway;
use App\Support\BridgeMessages;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Reads live telemetry from the Mac bridge, shared across concurrent pollers
 * for one second so the bridge is not hammered by every open dashboard.
 */
final class DeviceTelemetryService
{
    private const CACHE_KEY = 'saby:mac-bridge:telemetry';

    public function __construct(
        private readonly MacBridgeGateway $bridge,
        private readonly Cache $cache,
    ) {}

    public function current(): DeviceTelemetryData
    {
        /** @var DeviceTelemetryData */
        return $this->cache->remember(self::CACHE_KEY, 1, fn (): DeviceTelemetryData => $this->bridge->telemetry());
    }

    /** Telemetry only when the device attached to this Mac is the given one. */
    public function forDevice(Device $device): ?DeviceTelemetryData
    {
        $telemetry = $this->current();

        return $telemetry->bridgeReachable && $telemetry->deviceCode === $device->device_code
            ? $telemetry
            : null;
    }

    /**
     * Why a command for this device cannot be sent to the bridge right now,
     * or null when the device is the one attached to this Mac.
     */
    public function commandBlocker(Device $device, bool $requireUsb = false): ?string
    {
        $live = $this->current();

        return match (true) {
            ! $live->bridgeReachable => BridgeMessages::UNREACHABLE,
            $requireUsb && ($live->deviceCode !== $device->device_code || ! $live->usbConnected) => BridgeMessages::usbRequired($device->device_code),
            $live->deviceCode === null || $live->deviceCode === '' => BridgeMessages::NO_DEVICE_ATTACHED,
            $live->deviceCode !== $device->device_code => BridgeMessages::otherDeviceAttached($live->deviceCode, $device->device_code),
            default => null,
        };
    }

    public function forget(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }
}
