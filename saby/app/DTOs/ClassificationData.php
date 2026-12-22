<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\ClassificationLabel;
use Carbon\CarbonImmutable;

/** One classified clip (<= 5 s) as reported by the classification service (FR-06). */
final readonly class ClassificationData
{
    /** Model verdicts sent alongside the binary label; used only by the optional episode rule. */
    public const VERDICTS = ['normal', 'abnormal', 'noise', 'invalid'];

    public function __construct(
        public ClassificationLabel $label,
        public float $confidence,
        public CarbonImmutable $capturedAt,
        public ?string $verdict = null,
    ) {}

    /** Noise and invalid clips are no verdict for the episode rule. */
    public function isVerdict(): bool
    {
        return $this->verdict === null || in_array($this->verdict, ['normal', 'abnormal'], true);
    }
}
