<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class BridgeCommandResultData
{
    public function __construct(
        public bool $ok,
        public string $message,
    ) {}
}
