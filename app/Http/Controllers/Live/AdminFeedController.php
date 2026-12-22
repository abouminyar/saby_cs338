<?php

declare(strict_types=1);

namespace App\Http\Controllers\Live;

use App\Actions\Admin\GetSystemStatsAction;
use App\Actions\Admin\ListDevicesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ViewAdminRequest;
use App\Http\Resources\DeviceResource;
use App\Http\Resources\SystemStatsResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class AdminFeedController extends Controller
{
    public function devices(ViewAdminRequest $request, ListDevicesAction $devices): AnonymousResourceCollection
    {
        return DeviceResource::collection($devices->execute());
    }

    public function stats(ViewAdminRequest $request, GetSystemStatsAction $stats): SystemStatsResource
    {
        return new SystemStatsResource($stats->execute());
    }
}
