<?php

declare(strict_types=1);

namespace App\Actions\Devices;

use App\DTOs\BridgeCommandResultData;
use App\DTOs\WifiCredentialsData;
use App\Models\Device;
use App\Services\Devices\DeviceTelemetryService;
use App\Services\MacBridge\Contracts\MacBridgeGateway;

/**
 * Writes home Wi-Fi credentials to the unit over USB (through the Mac bridge),
 * replacing the setup-hotspot flow. The credentials are never stored by SABY.
 */
final class ConfigureDeviceWifiAction
{
    public function __construct(
        private readonly MacBridgeGateway $bridge,
        private readonly DeviceTelemetryService $telemetry,
    ) {}

    public function execute(Device $device, WifiCredentialsData $credentials): BridgeCommandResultData
    {
        if (($blocker = $this->telemetry->commandBlocker($device, requireUsb: true)) !== null) {
            return new BridgeCommandResultData(false, $blocker);
        }

        $result = $this->bridge->configureWifi($credentials);
        $this->telemetry->forget();

        return $result;
    }
}
