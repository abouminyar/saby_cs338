<?php

declare(strict_types=1);

namespace App\Actions\Children;

use App\Models\Child;
use App\Models\User;
use Carbon\CarbonImmutable;

/** FR-02: register a child under the signed-in parent. */
final class RegisterChildAction
{
    public function execute(User $parent, string $name, CarbonImmutable $birthDate): Child
    {
        /** @var Child */
        return $parent->children()->create([
            'name' => $name,
            'birth_date' => $birthDate->toDateString(),
        ]);
    }
}
