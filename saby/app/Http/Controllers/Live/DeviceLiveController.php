<?php

declare(strict_types=1);

namespace App\Http\Controllers\Live;

use App\Actions\Devices\ConfigureDeviceWifiAction;
use App\Actions\Devices\SetDeviceMonitoringAction;
use App\Actions\Devices\StartDeviceTestAction;
use App\Actions\Devices\StopDeviceTestAction;
use App\DTOs\BridgeCommandResultData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Live\ConfigureWifiRequest;
use App\Http\Requests\Live\DeviceLiveRequest;
use App\Http\Requests\Live\SetMonitoringRequest;
use App\Http\Resources\DeviceTelemetryResource;
use App\Services\Devices\DeviceTelemetryService;
use Illuminate\Http\JsonResponse;

/** Feeds the interactive device mock-up with the real device's state. */
final class DeviceLiveController extends Controller
{
    public function show(DeviceLiveRequest $request, DeviceTelemetryService $telemetry): DeviceTelemetryResource
    {
        $device = $request->device()->load('child');

        return new DeviceTelemetryResource($device, $telemetry->forDevice($device), $telemetry->current());
    }

    public function test(DeviceLiveRequest $request, StartDeviceTestAction $startTest): JsonResponse
    {
        $result = $startTest->execute($request->device());

        return new JsonResponse([
            'ok' => $result->accepted,
            'message' => $result->message,
            'waiting_for_device' => $result->waitingForDevice,
        ], $result->accepted ? 200 : 409);
    }

    public function stop(DeviceLiveRequest $request, StopDeviceTestAction $stopTest): JsonResponse
    {
        return $this->commandResponse($stopTest->execute($request->device()));
    }

    public function wifi(ConfigureWifiRequest $request, ConfigureDeviceWifiAction $configure): JsonResponse
    {
        return $this->commandResponse($configure->execute($request->device(), $request->toDto()));
    }

    public function monitoring(SetMonitoringRequest $request, SetDeviceMonitoringAction $setMonitoring): JsonResponse
    {
        return $this->commandResponse($setMonitoring->execute($request->device(), $request->enabled()));
    }

    /** 409 when the bridge or the device could not carry out the command. */
    private function commandResponse(BridgeCommandResultData $result): JsonResponse
    {
        return new JsonResponse(['ok' => $result->ok, 'message' => $result->message], $result->ok ? 200 : 409);
    }
}
