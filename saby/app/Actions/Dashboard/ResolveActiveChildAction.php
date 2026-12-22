<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\Child;
use App\Models\User;

/** Picks which of the parent's children the dashboard is showing. */
final class ResolveActiveChildAction
{
    public function execute(User $parent, ?int $requestedChildId = null): ?Child
    {
        $children = $parent->children()->with('device')->orderBy('id')->get();

        return $children->firstWhere('id', $requestedChildId) ?? $children->first();
    }
}
