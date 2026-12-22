<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetSystemStatsAction;
use App\Actions\Admin\ListDevicesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ViewAdminRequest;
use App\Http\Resources\DeviceResource;
use App\Http\Resources\SystemStatsResource;
use Illuminate\Contracts\View\View;

final class OverviewController extends Controller
{
    public function __invoke(ViewAdminRequest $request, GetSystemStatsAction $stats, ListDevicesAction $devices): View
    {
        return view('admin.overview', [
            'stats' => (new SystemStatsResource($stats->execute()))->resolve($request),
            'devices' => DeviceResource::collection($devices->execute())->resolve($request),
        ]);
    }
}
