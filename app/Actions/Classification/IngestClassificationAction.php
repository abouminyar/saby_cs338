<?php

declare(strict_types=1);

namespace App\Actions\Classification;

use App\DTOs\ClassificationData;
use App\Models\Device;
use App\Models\SeizureEvent;
use App\Services\Devices\SeizureDetector;
use Illuminate\Database\ConnectionInterface;

/**
 * UC-SNS-02: store the latest classification on the device (drives the live
 * indicator, FR-08) and persist one seizure event when a seizure episode starts
 * (FR-07, rule in SeizureDetector). No audio is ever stored here (NFR-05).
 */
final class IngestClassificationAction
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly SeizureDetector $detector,
    ) {}

    public function execute(Device $device, ClassificationData $classification): ?SeizureEvent
    {
        return $this->db->transaction(function () use ($device, $classification): ?SeizureEvent {
            $device->forceFill([
                'last_seen_at' => now(),
                'last_label' => $classification->label,
                'last_confidence' => round($classification->confidence, 3),
                'last_classified_at' => $classification->capturedAt,
            ]);
            $starts = $this->detector->register($device, $classification);
            $device->save();

            if ($device->child_id === null || ! $starts) {
                return null;
            }

            return SeizureEvent::query()->create([
                'child_id' => $device->child_id,
                'device_id' => $device->id,
                'detected_at' => $classification->capturedAt,
                'confidence_score' => round($classification->confidence, 3),
            ]);
        });
    }
}
