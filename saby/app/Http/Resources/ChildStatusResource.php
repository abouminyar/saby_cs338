<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\ChildLiveStatusData;
use App\Support\ArabicDateFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ChildLiveStatusData $resource */
final class ChildStatusResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $status = $this->resource;
        $device = $status->device;

        return [
            'child' => ['id' => $status->child->id, 'name' => $status->child->name],
            'state' => match (true) {
                $device === null => 'unlinked',
                $status->label === null => 'waiting',
                default => $status->label->value,
            },
            'label' => $status->label?->label(),
            'confidence' => $status->confidence,
            'is_seizure' => $status->isSeizure,
            'threshold' => $status->threshold,
            'seizure_rule' => $status->seizureRule,
            'seizure_rule_sentence' => $status->seizureRuleSentence,
            'classified_at' => $status->classifiedAt?->toIso8601String(),
            'classified_relative' => ArabicDateFormatter::relative($status->classifiedAt),
            'device' => $device === null ? null : [
                'id' => $device->id,
                'code' => $device->device_code,
                'online' => $status->deviceOnline,
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
                'last_seen_relative' => ArabicDateFormatter::relative($device->last_seen_at),
            ],
            'latest_seizure' => $status->latestSeizure === null ? null : new SeizureEventResource($status->latestSeizure),
            'seizures_last_7_days' => $status->seizuresLast7Days,
            'server_time' => now()->toIso8601String(),
        ];
    }
}
