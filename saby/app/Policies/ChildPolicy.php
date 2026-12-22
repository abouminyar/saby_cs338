<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Child;
use App\Models\User;

final class ChildPolicy
{
    public function view(User $user, Child $child): bool
    {
        return $child->isOwnedBy($user);
    }
}
