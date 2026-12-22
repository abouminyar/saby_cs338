<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parent;

use App\Actions\Devices\LinkDeviceToChildAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Parent\LinkDeviceRequest;
use App\Http\Resources\DeviceResource;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DeviceLinkController extends Controller
{
    public function create(Request $request): View
    {
        $children = $request->user()->children()->with('device.child')->orderBy('id')->get();

        return view('parent.device', [
            'children' => $children,
            'devices' => DeviceResource::collection($children->pluck('device')->filter()->values())->resolve($request),
        ]);
    }

    public function store(LinkDeviceRequest $request, LinkDeviceToChildAction $link): RedirectResponse
    {
        $device = $link->execute($request->toDto());

        return redirect()->route('parent.device')
            ->with('success', "تم ربط الجهاز {$device->device_code} بنجاح. ستُنسب أحداث هذا الجهاز إلى {$device->child?->name}.");
    }
}
