<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\DTOs\SystemStatsData;
use App\Enums\UserRole;
use App\Models\Child;
use App\Models\Device;
use App\Models\SeizureEvent;
use App\Models\User;
use App\Services\Devices\DeviceConnectivityService;

/** UC-ADM-03 / FR-16: counts straight from the database. */
final class GetSystemStatsAction
{
    public function __construct(private readonly DeviceConnectivityService $connectivity) {}

    public function execute(): SystemStatsData
    {
        return new SystemStatsData(
            parents: User::query()->where('role', UserRole::Parent->value)->count(),
            children: Child::query()->count(),
            devices: Device::query()->count(),
            onlineDevices: Device::query()->where('last_seen_at', '>=', $this->connectivity->onlineCutoff())->count(),
            seizures: SeizureEvent::query()->count(),
        );
    }
}
