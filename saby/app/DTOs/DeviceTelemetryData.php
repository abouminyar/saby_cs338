<?php

declare(strict_types=1);

namespace App\DTOs;

use Carbon\CarbonImmutable;

/** Live state of the physical sensor unit as seen from this Mac. */
final readonly class DeviceTelemetryData
{
    public function __construct(
        public bool $bridgeReachable,
        public ?string $deviceCode,
        public bool $streaming,
        public bool $usbConnected,
        public ?string $usbPort,
        public ?string $ipAddress,
        public int $packets,
        public int $lostPackets,
        public bool $recording,
        public int $recordingProgress,
        public string $modelState,
        public ?BridgeAnalysisData $lastAnalysis,
        public CarbonImmutable $checkedAt,
        public bool $monitoring = false,
    ) {}

    public static function unreachable(): self
    {
        return new self(
            bridgeReachable: false,
            deviceCode: null,
            streaming: false,
            usbConnected: false,
            usbPort: null,
            ipAddress: null,
            packets: 0,
            lostPackets: 0,
            recording: false,
            recordingProgress: 0,
            modelState: 'offline',
            lastAnalysis: null,
            checkedAt: CarbonImmutable::now(),
        );
    }

    public function packetLossRatio(): float
    {
        $total = $this->packets + $this->lostPackets;

        return $total === 0 ? 0.0 : $this->lostPackets / $total;
    }
}
