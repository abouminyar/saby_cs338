<?php

declare(strict_types=1);

namespace App\Actions\Seizures;

use App\Models\SeizureEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** UC-USR-06 / FR-11: the parent's own seizures only (FR-14), newest first. */
final class ListChildSeizuresAction
{
    /** @return Collection<int, SeizureEvent> */
    public function execute(User $parent, ?int $limit = null): Collection
    {
        return SeizureEvent::query()
            ->whereHas('child', fn ($query) => $query->where('user_id', $parent->id))
            ->with(['child:id,name', 'device:id,device_code'])
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->when($limit !== null, fn ($query) => $query->limit((int) $limit))
            ->get();
    }
}
