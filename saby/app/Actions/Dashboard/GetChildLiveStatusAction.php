<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\DTOs\ChildLiveStatusData;
use App\Models\Child;
use App\Services\Devices\DeviceConnectivityService;
use App\Services\Devices\SeizureDetector;

/** UC-USR-03 / FR-08: latest classification result for one child. */
final class GetChildLiveStatusAction
{
    public function __construct(
        private readonly DeviceConnectivityService $connectivity,
        private readonly SeizureDetector $detector,
    ) {}

    public function execute(Child $child): ChildLiveStatusData
    {
        $child->loadMissing('device');
        $device = $child->device;
        $latest = $child->seizureEvents()->latest('detected_at')->latest('id')->first();
        $label = $device?->last_label;
        $confidence = $device?->last_confidence !== null ? (float) $device->last_confidence : null;

        return new ChildLiveStatusData(
            child: $child,
            device: $device,
            deviceOnline: $device !== null && $this->connectivity->isOnline($device),
            label: $label,
            confidence: $confidence,
            classifiedAt: $device?->last_classified_at,
            latestSeizure: $latest,
            seizuresLast7Days: $child->seizureEvents()->where('detected_at', '>=', now()->subDays(7))->count(),
            seizureRule: $this->detector->ruleText(),
            seizureRuleSentence: $this->detector->ruleSentence(),
            threshold: $this->detector->usesEpisodes() ? null : $this->detector->threshold(),
            isSeizure: $this->detector->isActive($device),
        );
    }
}
