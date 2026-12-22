<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Validation\Rule;

final class UpdateUserStatusRequest extends AdminRequest
{
    protected function authorizeTarget(): bool
    {
        $target = $this->route('user');

        return $target instanceof User && ! $target->isAdmin();
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(UserStatus::class)]];
    }

    public function target(): User
    {
        /** @var User */
        return $this->route('user');
    }

    public function status(): UserStatus
    {
        return UserStatus::from($this->string('status')->toString());
    }
}
