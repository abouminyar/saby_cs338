<?php

declare(strict_types=1);

namespace App\Services\MacBridge\Contracts;

use App\DTOs\BridgeCommandResultData;
use App\DTOs\DeviceTelemetryData;
use App\DTOs\DeviceTestResultData;
use App\DTOs\WifiCredentialsData;

/**
 * Port to the process on this Mac that talks to the physical sensor unit
 * (UDP audio stream, USB serial, CNN14 inference).
 */
interface MacBridgeGateway
{
    public function telemetry(): DeviceTelemetryData;

    public function startTest(): DeviceTestResultData;

    /** @return bool whether the bridge confirmed the stop */
    public function stopTest(): bool;

    /** Starts/stops the bridge's automatic capture loop (5 s every 15 s). */
    public function setMonitoring(bool $enabled): BridgeCommandResultData;

    /** Saves home Wi-Fi on the USB-attached unit (firmware v3 "WIFI|ssid|pass"). */
    public function configureWifi(WifiCredentialsData $credentials): BridgeCommandResultData;
}
