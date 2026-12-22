<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SeizureEvent;
use App\Models\User;

final class SeizureEventPolicy
{
    public function update(User $user, SeizureEvent $event): bool
    {
        return $event->child()->where('user_id', $user->id)->exists();
    }
}
