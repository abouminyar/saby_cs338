<?php

declare(strict_types=1);

namespace App\Actions\Devices;

use App\DTOs\BridgeCommandResultData;
use App\Models\Device;
use App\Services\Devices\DeviceTelemetryService;
use App\Services\MacBridge\Contracts\MacBridgeGateway;
use App\Support\BridgeMessages;

/** Cancels a running test clip; reports failure instead of claiming success. */
final class StopDeviceTestAction
{
    public function __construct(
        private readonly MacBridgeGateway $bridge,
        private readonly DeviceTelemetryService $telemetry,
    ) {}

    public function execute(Device $device): BridgeCommandResultData
    {
        // A parent may only stop a recording on their own unit (FR-14).
        if (($blocker = $this->telemetry->commandBlocker($device)) !== null) {
            return new BridgeCommandResultData(false, $blocker);
        }

        $stopped = $this->bridge->stopTest();
        $this->telemetry->forget();

        return new BridgeCommandResultData($stopped, $stopped ? BridgeMessages::TEST_STOPPED : BridgeMessages::STOP_FAILED);
    }
}
