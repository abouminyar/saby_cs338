<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Database\ConnectionInterface;

/** UC-ADM-04 / FR-17: children and their events cascade; linked devices are released. */
final class DeleteUserAction
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function execute(User $user): void
    {
        $this->db->transaction(function () use ($user): void {
            $this->db->table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });
    }
}
