<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class LinkDeviceData
{
    public function __construct(
        public int $childId,
        public string $deviceCode,
    ) {}
}
