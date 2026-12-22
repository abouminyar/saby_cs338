<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ListDevicesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ViewAdminRequest;
use App\Http\Resources\DeviceResource;
use App\Services\Devices\DeviceTelemetryService;
use Illuminate\Contracts\View\View;

final class DeviceController extends Controller
{
    public function index(ViewAdminRequest $request, ListDevicesAction $devices, DeviceTelemetryService $telemetry): View
    {
        return view('admin.devices', [
            'devices' => DeviceResource::collection($devices->execute())->resolve($request),
            'attachedCode' => $telemetry->current()->deviceCode,
        ]);
    }
}
