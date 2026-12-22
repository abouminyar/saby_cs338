<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;

/** UC-ADM-04 / FR-17: a suspended account loses its open sessions immediately. */
final class ChangeUserStatusAction
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function execute(User $user, UserStatus $status): User
    {
        $this->db->transaction(function () use ($user, $status): void {
            $user->forceFill(['status' => $status])->save();

            if ($status === UserStatus::Suspended) {
                $this->db->table('sessions')->where('user_id', $user->id)->delete();
                $user->forceFill(['remember_token' => null])->save();
            }
        });

        return $user;
    }
}
