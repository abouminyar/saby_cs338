<?php

declare(strict_types=1);

namespace App\DTOs;

/** FR-16: counts of users, devices and seizures. */
final readonly class SystemStatsData
{
    public function __construct(
        public int $parents,
        public int $children,
        public int $devices,
        public int $onlineDevices,
        public int $seizures,
    ) {}
}
