<?php

declare(strict_types=1);

namespace App\DTOs;

/** Last cnn14_saby3 analysis reported by the bridge (mvp_app.py). */
final readonly class BridgeAnalysisData
{
    /** @param array{normal: float, abnormal: float, noise: float}|null $probabilities */
    public function __construct(
        public string $verdict,
        public string $label,
        public float $confidence,
        public bool $abnormal,
        public ?array $probabilities,
        public string $detail = '',
    ) {}

    /** @param array<string, mixed> $payload */
    public static function fromArray(array $payload): self
    {
        $p = is_array($payload['probabilities'] ?? null) ? $payload['probabilities'] : null;

        return new self(
            verdict: (string) ($payload['verdict'] ?? ''),
            label: (string) ($payload['label'] ?? ''),
            confidence: (float) ($payload['confidence'] ?? 0.0),
            detail: (string) ($payload['detail'] ?? ''),
            abnormal: (bool) ($payload['abnormal'] ?? false),
            probabilities: $p === null ? null : [
                'normal' => (float) ($p['normal'] ?? 0.0),
                'abnormal' => (float) ($p['abnormal'] ?? 0.0),
                'noise' => (float) ($p['noise'] ?? 0.0),
            ],
        );
    }
}
