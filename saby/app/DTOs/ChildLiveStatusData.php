<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\ClassificationLabel;
use App\Models\Child;
use App\Models\Device;
use App\Models\SeizureEvent;
use Carbon\CarbonInterface;

/** Everything the live-status indicator (FR-08) needs for one child. */
final readonly class ChildLiveStatusData
{
    public function __construct(
        public Child $child,
        public ?Device $device,
        public bool $deviceOnline,
        public ?ClassificationLabel $label,
        public ?float $confidence,
        public ?CarbonInterface $classifiedAt,
        public ?SeizureEvent $latestSeizure,
        public int $seizuresLast7Days,
        public string $seizureRule,
        public string $seizureRuleSentence,
        public ?float $threshold,
        public bool $isSeizure,
    ) {}
}
