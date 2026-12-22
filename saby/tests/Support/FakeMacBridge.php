<?php

declare(strict_types=1);

namespace Tests\Support;

use App\DTOs\BridgeCommandResultData;
use App\DTOs\DeviceTelemetryData;
use App\DTOs\DeviceTestResultData;
use App\DTOs\WifiCredentialsData;
use App\Services\MacBridge\Contracts\MacBridgeGateway;
use Carbon\CarbonImmutable;

/** In-memory stand-in for mvp_app.py; records every command it receives. */
final class FakeMacBridge implements MacBridgeGateway
{
    /** @var list<string> */
    public array $commands = [];

    public function __construct(
        public ?string $attachedCode = null,
        public bool $usb = false,
        public bool $streaming = true,
        public bool $monitoring = false,
        public bool $commandsSucceed = true,
    ) {}

    public static function unreachable(): self
    {
        return new self;
    }

    public function telemetry(): DeviceTelemetryData
    {
        if ($this->attachedCode === null) {
            return DeviceTelemetryData::unreachable();
        }

        return new DeviceTelemetryData(
            bridgeReachable: true,
            deviceCode: $this->attachedCode,
            streaming: $this->streaming,
            usbConnected: $this->usb,
            usbPort: $this->usb ? '/dev/cu.usbmodem101' : null,
            ipAddress: '172.20.10.5',
            packets: 1200,
            lostPackets: 3,
            recording: false,
            recordingProgress: 0,
            modelState: 'CNN14 ready',
            lastAnalysis: null,
            checkedAt: CarbonImmutable::now(),
            monitoring: $this->monitoring,
        );
    }

    public function startTest(): DeviceTestResultData
    {
        $this->commands[] = 'start';

        return new DeviceTestResultData(true, 'بدأ التسجيل');
    }

    public function stopTest(): bool
    {
        $this->commands[] = 'stop';

        return $this->commandsSucceed;
    }

    public function setMonitoring(bool $enabled): BridgeCommandResultData
    {
        $this->commands[] = 'monitor:'.($enabled ? 'on' : 'off');
        $this->monitoring = $enabled;

        return new BridgeCommandResultData(true, $enabled ? 'on' : 'off');
    }

    public function configureWifi(WifiCredentialsData $credentials): BridgeCommandResultData
    {
        $this->commands[] = 'wifi:'.$credentials->ssid;

        return new BridgeCommandResultData(true, 'saved '.$credentials->ssid);
    }
}
