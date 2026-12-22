<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\DTOs\RegisterParentData;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Database\ConnectionInterface;

/** UC-USR-01 / FR-02: create the parent account and the first child atomically, then sign in. */
final class RegisterParentAction
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly StatefulGuard $guard,
    ) {}

    public function execute(RegisterParentData $data): User
    {
        $user = $this->db->transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data->name,
                'email' => $data->email,
                'password' => $data->password, // hashed by the model cast (NFR-03)
                'role' => UserRole::Parent,
                'status' => UserStatus::Active,
            ]);

            $user->children()->create([
                'name' => $data->childName,
                'birth_date' => $data->childBirthDate->toDateString(),
            ]);

            return $user;
        });

        $this->guard->login($user);

        return $user;
    }
}
