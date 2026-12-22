<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\ClassificationData;
use App\Enums\ClassificationLabel;
use App\Models\Device;
use App\Services\Devices\SeizureDetector;
use Carbon\CarbonImmutable;
use Illuminate\Config\Repository;
use Tests\TestCase;

/**
 * Default rule (SRS 3.1 / FR-10): "abnormal" with confidence >= 0.70 is a seizure.
 * Optional episode rule: 2 of the last 3 verdicts abnormal, extended by each abnormal
 * clip, ended after 60 s without one; noise / invalid neither start nor break it.
 */
final class SeizureDetectorTest extends TestCase
{
    private SeizureDetector $detector;

    private Device $device;

    private CarbonImmutable $t;

    protected function setUp(): void
    {
        parent::setUp();
        $this->detector = new SeizureDetector(new Repository(['saby' => ['seizure_rule' => 'episode']]));
        $this->device = new Device;
        $this->t = CarbonImmutable::parse('2026-12-16 10:00:00');
    }

    /** Feed clips 15 s apart; returns, per clip, whether it starts an episode. */
    private function feed(string ...$labels): array
    {
        return array_map(function (string $label): bool {
            $binary = $label === 'abnormal' ? ClassificationLabel::Abnormal : ClassificationLabel::Normal;
            $starts = $this->detector->register($this->device, new ClassificationData($binary, 0.8, $this->t, $label));
            $this->t = $this->t->addSeconds(15);

            return $starts;
        }, $labels);
    }

    /** @return array<string, array{ClassificationLabel, float, bool}> */
    public static function boundaries(): array
    {
        return [
            'TC-25 abnormal at exactly 0.70 is a seizure' => [ClassificationLabel::Abnormal, 0.70, true],
            'TC-25 abnormal at 0.69 is not' => [ClassificationLabel::Abnormal, 0.69, false],
            'abnormal at 1.0 is a seizure' => [ClassificationLabel::Abnormal, 1.0, true],
            'normal with high confidence is never a seizure' => [ClassificationLabel::Normal, 0.99, false],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('boundaries')]
    public function test_default_threshold_rule(ClassificationLabel $label, float $confidence, bool $expected): void
    {
        $detector = new SeizureDetector(new Repository([]));
        $clip = new ClassificationData($label, $confidence, CarbonImmutable::now());

        $this->assertFalse($detector->usesEpisodes());
        $this->assertSame(0.70, $detector->threshold());
        $this->assertSame($expected, $detector->register(new Device, $clip));
        $this->assertSame($expected, $detector->isActive(new Device(['last_label' => $label, 'last_confidence' => $confidence])));
    }

    public function test_threshold_rule_stores_every_abnormal_clip_and_ignores_the_verdict_field(): void
    {
        $detector = new SeizureDetector(new Repository(['saby' => ['seizure_threshold' => 0.6]]));
        $clip = fn (string $verdict) => new ClassificationData(ClassificationLabel::Abnormal, 0.65, CarbonImmutable::now(), $verdict);

        $this->assertSame([true, true, true], [$detector->register($this->device, $clip('abnormal')), $detector->register($this->device, $clip('abnormal')), $detector->register($this->device, $clip('noise'))]);
        $this->assertSame('العتبة 60%', $detector->ruleText());
    }

    public function test_episode_rule_text(): void
    {
        $this->assertSame(['start_abnormal' => 2, 'start_window' => 3, 'end_after_seconds' => 60, 'history_seconds' => 90], $this->detector->rule());
        $this->assertSame('2 من آخر 3 مقاطع غير طبيعية', $this->detector->ruleText());
    }

    public function test_one_abnormal_clip_is_not_a_seizure(): void
    {
        $this->assertSame([false, false, false], $this->feed('abnormal', 'normal', 'normal'));
        $this->assertFalse($this->detector->isActive($this->device, $this->t));
    }

    public function test_second_abnormal_within_three_starts_once_and_extends(): void
    {
        $this->assertSame([false, false, true, false, false], $this->feed('abnormal', 'normal', 'abnormal', 'abnormal', 'abnormal'));
        $this->assertTrue($this->detector->isActive($this->device, $this->t));
    }

    public function test_episode_ends_after_sixty_seconds_without_abnormal(): void
    {
        $this->feed('abnormal', 'abnormal');
        $last = $this->t->subSeconds(15);
        $this->assertTrue($this->detector->isActive($this->device, $last->addSeconds(60)));
        $this->assertFalse($this->detector->isActive($this->device, $last->addSeconds(61)));
    }

    public function test_noise_and_invalid_are_ignored(): void
    {
        $this->assertSame([false, false, false, false], $this->feed('noise', 'invalid', 'noise', 'invalid'));
        $this->assertSame([], $this->device->recent_verdicts ?? []);
        $this->assertSame([false, false, false, true], $this->feed('abnormal', 'noise', 'invalid', 'abnormal'));
    }

    public function test_only_the_last_three_verdicts_count(): void
    {
        $this->feed('abnormal', 'normal', 'normal', 'normal');
        $this->assertCount(3, $this->device->recent_verdicts);
        $this->assertSame([false], $this->feed('abnormal'));
    }

    public function test_rule_comes_from_configuration(): void
    {
        $this->detector = new SeizureDetector(new Repository(['saby' => ['seizure_rule' => 'episode', 'episode' => ['start_abnormal' => 1, 'start_window' => 1]]]));
        $this->assertSame([true], $this->feed('abnormal'));
    }

    public function test_no_device_or_no_episode_is_never_active(): void
    {
        $this->assertFalse($this->detector->isActive(null));
        $this->assertFalse($this->detector->isActive(new Device));
    }
}
