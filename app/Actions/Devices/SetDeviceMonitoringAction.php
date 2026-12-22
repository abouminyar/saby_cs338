<?php

declare(strict_types=1);

namespace App\Actions\Devices;

use App\DTOs\BridgeCommandResultData;
use App\Models\Device;
use App\Services\Devices\DeviceTelemetryService;
use App\Services\MacBridge\Contracts\MacBridgeGateway;

/** Starts or stops continuous monitoring (UC-SNS-01: a clip every 15 s) for the attached unit. */
final class SetDeviceMonitoringAction
{
    public function __construct(
        private readonly MacBridgeGateway $bridge,
        private readonly DeviceTelemetryService $telemetry,
    ) {}

    public function execute(Device $device, bool $enabled): BridgeCommandResultData
    {
        if (($blocker = $this->telemetry->commandBlocker($device)) !== null) {
            return new BridgeCommandResultData(false, $blocker);
        }

        $result = $this->bridge->setMonitoring($enabled);
        $this->telemetry->forget();

        return $result;
    }
}
