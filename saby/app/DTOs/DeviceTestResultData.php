<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class DeviceTestResultData
{
    public function __construct(
        public bool $accepted,
        public string $message,
        public bool $waitingForDevice = false,
        public ?BridgeAnalysisData $analysis = null,
    ) {}
}
