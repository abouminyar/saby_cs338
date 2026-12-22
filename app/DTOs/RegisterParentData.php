<?php

declare(strict_types=1);

namespace App\DTOs;

use Carbon\CarbonImmutable;

final readonly class RegisterParentData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public string $childName,
        public CarbonImmutable $childBirthDate,
    ) {}
}
