<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\User;

final class DeleteUserRequest extends AdminRequest
{
    protected function authorizeTarget(): bool
    {
        $target = $this->route('user');

        return $target instanceof User && ! $target->isAdmin();
    }

    public function target(): User
    {
        /** @var User */
        return $this->route('user');
    }
}
