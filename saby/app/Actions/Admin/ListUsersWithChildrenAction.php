<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** UC-ADM-01 / FR-12. */
final class ListUsersWithChildrenAction
{
    /** @return Collection<int, User> */
    public function execute(): Collection
    {
        return User::query()
            ->where('role', UserRole::Parent->value)
            ->with(['children' => fn ($query) => $query->with('device:id,child_id,device_code')->withCount('seizureEvents')])
            ->latest('id')
            ->get();
    }
}
