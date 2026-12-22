<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\Device;
use Illuminate\Database\Eloquent\Collection;

/** UC-ADM-02 / FR-13. */
final class ListDevicesAction
{
    /** @return Collection<int, Device> */
    public function execute(): Collection
    {
        return Device::query()
            ->with('child.user:id,name,email')
            ->withCount('seizureEvents')
            ->orderBy('device_code')
            ->get();
    }
}
