<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

final class DevicePolicy
{
    public function view(User $user, Device $device): bool
    {
        return $user->isAdmin() || $this->owns($user, $device);
    }

    public function test(User $user, Device $device): bool
    {
        return $this->view($user, $device);
    }

    private function owns(User $user, Device $device): bool
    {
        return $device->child_id !== null
            && $device->child()->where('user_id', $user->id)->exists();
    }
}
