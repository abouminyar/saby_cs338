<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class WifiCredentialsData
{
    public function __construct(
        public string $ssid,
        public string $password,
    ) {}
}
