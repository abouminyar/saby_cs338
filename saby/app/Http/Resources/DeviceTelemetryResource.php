<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\DeviceTelemetryData;
use App\Models\Device;
use App\Services\Devices\DeviceConnectivityService;
use App\Support\ArabicDateFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Live state for the device mock-up: what the database knows about the
 * device plus what the Mac bridge sees right now (null when it is not the
 * device attached to this Mac).
 */
final class DeviceTelemetryResource extends JsonResource
{
    public function __construct(
        private readonly Device $device,
        private readonly ?DeviceTelemetryData $telemetry,
        private readonly DeviceTelemetryData $bridge,
    ) {
        parent::__construct($device);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $live = $this->telemetry;
        $connectivity = app(DeviceConnectivityService::class);

        return [
            'device' => [
                'id' => $this->device->id,
                'code' => $this->device->device_code,
                'online' => $connectivity->isOnline($this->device),
                'last_seen_relative' => ArabicDateFormatter::relative($this->device->last_seen_at),
                'last_label' => $this->device->last_label?->value,
                'last_confidence' => $this->device->last_confidence !== null ? (float) $this->device->last_confidence : null,
                'child' => $this->device->child?->name,
            ],
            'bridge' => [
                'reachable' => $this->bridge->bridgeReachable,
                'attached_code' => $this->bridge->deviceCode,
                'model' => $this->bridge->modelState,
            ],
            'live' => $live === null ? null : [
                'streaming' => $live->streaming,
                'usb' => $live->usbConnected,
                'usb_port' => $live->usbPort,
                'ip' => $live->ipAddress,
                'packets' => $live->packets,
                'lost' => $live->lostPackets,
                'loss_ratio' => round($live->packetLossRatio(), 4),
                'recording' => $live->recording,
                'monitoring' => $live->monitoring,
                'progress' => $live->recordingProgress,
                'analysis' => $live->lastAnalysis === null ? null : [
                    'verdict' => $live->lastAnalysis->verdict,
                    'label' => $live->lastAnalysis->label,
                    'confidence' => $live->lastAnalysis->confidence,
                    'abnormal' => $live->lastAnalysis->abnormal,
                    'probabilities' => $live->lastAnalysis->probabilities,
                    'detail' => $live->lastAnalysis->detail,
                ],
            ],
            'checked_at' => $this->bridge->checkedAt->toIso8601String(),
        ];
    }
}
