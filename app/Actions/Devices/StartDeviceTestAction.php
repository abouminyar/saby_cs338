<?php

declare(strict_types=1);

namespace App\Actions\Devices;

use App\DTOs\DeviceTestResultData;
use App\Models\Device;
use App\Services\Devices\DeviceTelemetryService;
use App\Services\MacBridge\Contracts\MacBridgeGateway;

/** Asks the physical device (through the Mac bridge) to capture a 5-second test clip. */
final class StartDeviceTestAction
{
    public function __construct(
        private readonly MacBridgeGateway $bridge,
        private readonly DeviceTelemetryService $telemetry,
    ) {}

    public function execute(Device $device): DeviceTestResultData
    {
        if (($blocker = $this->telemetry->commandBlocker($device)) !== null) {
            return new DeviceTestResultData(false, $blocker);
        }

        $result = $this->bridge->startTest();
        $this->telemetry->forget();

        return $result;
    }
}
