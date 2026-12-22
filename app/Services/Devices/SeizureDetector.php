<?php

declare(strict_types=1);

namespace App\Services\Devices;

use App\DTOs\ClassificationData;
use App\Enums\ClassificationLabel;
use App\Models\Device;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * When does a classified clip count as a detected seizure?
 *
 * "threshold" (default, SRS 3.1 / FR-07 / FR-10): a clip labelled "abnormal" with
 * confidence >= the threshold (0.70) is a seizure; every such clip is stored.
 *
 * "episode" (optional, SABY_SEIZURE_RULE=episode): a seizure starts when
 * `start_abnormal` of the last `start_window` verdicts are abnormal, every abnormal
 * clip extends it, it ends after `end_after_seconds` without one, and noise /
 * invalid clips neither start nor break it. One event is stored per episode.
 */
final class SeizureDetector
{
    public function __construct(private readonly Config $config) {}

    public function usesEpisodes(): bool
    {
        return $this->config->get('saby.seizure_rule', 'threshold') === 'episode';
    }

    public function threshold(): float
    {
        return (float) $this->config->get('saby.seizure_threshold', 0.70);
    }

    /** @return array{start_abnormal: int, start_window: int, end_after_seconds: int, history_seconds: int} */
    public function rule(): array
    {
        return [
            'start_abnormal' => (int) $this->config->get('saby.episode.start_abnormal', 2),
            'start_window' => (int) $this->config->get('saby.episode.start_window', 3),
            'end_after_seconds' => (int) $this->config->get('saby.episode.end_after_seconds', 60),
            'history_seconds' => (int) $this->config->get('saby.episode.history_seconds', 90),
        ];
    }

    /** Threshold rule: an "abnormal" label at or above the threshold. */
    public function matches(?ClassificationLabel $label, ?float $confidence): bool
    {
        return $label === ClassificationLabel::Abnormal
            && $confidence !== null
            && $confidence >= $this->threshold();
    }

    /**
     * Apply one clip to the device (fills attributes, does not save).
     * Returns true when a seizure event must be stored for this clip.
     */
    public function register(Device $device, ClassificationData $clip): bool
    {
        if (! $this->usesEpisodes()) {
            return $this->matches($clip->label, $clip->confidence);
        }

        $rule = $this->rule();
        $at = $clip->capturedAt;
        $open = $this->episodeOpen($device, $at);

        if (! $clip->isVerdict()) {
            return false;
        }

        $recent = collect($device->recent_verdicts ?? [])
            ->filter(fn (array $v): bool => $at->getTimestamp() - (int) $v['at'] <= $rule['history_seconds'])
            ->push(['label' => $clip->label->value, 'at' => $at->getTimestamp()])
            ->take(-$rule['start_window'])
            ->values()
            ->all();
        $device->recent_verdicts = $recent;

        if ($clip->label !== ClassificationLabel::Abnormal) {
            return false;
        }

        if ($open) {
            $device->episode_last_abnormal_at = $at;

            return false;
        }

        if (collect($recent)->where('label', ClassificationLabel::Abnormal->value)->count() < $rule['start_abnormal']) {
            return false;
        }

        $device->episode_last_abnormal_at = $at;

        return true;
    }

    /** Is the child's last known state a seizure? */
    public function isActive(?Device $device, ?CarbonInterface $at = null): bool
    {
        if ($device === null) {
            return false;
        }

        if (! $this->usesEpisodes()) {
            $confidence = $device->last_confidence !== null ? (float) $device->last_confidence : null;

            return $this->matches($device->last_label, $confidence);
        }

        return $this->episodeOpen($device, $at ?? now());
    }

    private function episodeOpen(Device $device, CarbonInterface $at): bool
    {
        $last = $device->episode_last_abnormal_at;

        return $last !== null && $at->getTimestamp() - $last->getTimestamp() <= $this->rule()['end_after_seconds'];
    }

    /** Short Arabic description of the active rule, for the dashboards. */
    public function ruleText(): string
    {
        if (! $this->usesEpisodes()) {
            return sprintf('العتبة %d%%', (int) round($this->threshold() * 100));
        }

        $rule = $this->rule();

        return sprintf('%d من آخر %d مقاطع غير طبيعية', $rule['start_abnormal'], $rule['start_window']);
    }

    /** Footer line for the seizures card. */
    public function ruleSentence(): string
    {
        return $this->usesEpisodes()
            ? 'نوبة = مقطعان غير طبيعيين من آخر ثلاثة'
            : 'مقاطع غير طبيعية بثقة ≥ العتبة';
    }
}
