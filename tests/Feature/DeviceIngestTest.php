<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Devices\RegisterDeviceAction;
use App\Models\Device;
use App\Models\SeizureEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Device ingest API (NFR-04, FR-04, FR-06, FR-07, NFR-05): TC-14, TC-21 … TC-26. */
final class DeviceIngestTest extends TestCase
{
    use RefreshDatabase;

    private const CLIP = ['label' => 'normal', 'confidence' => 0.9];

    private Device $device;

    /** @var array<string, string> */
    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        ['device' => $this->device, 'key' => $key] = app(RegisterDeviceAction::class)->execute('DEV-1001');
        $this->headers = ['X-Device-Code' => 'DEV-1001', 'X-Device-Key' => $key];

        $child = User::factory()->create()->children()->create(['name' => 'آدم', 'birth_date' => now()->subMonths(6)->toDateString()]);
        $this->device->forceFill(['child_id' => $child->id])->save();
    }

    private function classify(array $payload): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/v1/device/classifications', $payload + ['label' => 'abnormal', 'confidence' => 0.8], $this->headers);
    }

    public function test_tc26_missing_key_is_rejected_with_message(): void
    {
        $this->postJson('/api/v1/device/classifications', self::CLIP)
            ->assertUnauthorized()->assertExactJson(['message' => 'مفتاح تعريف الجهاز مفقود.']);
        $this->postJson('/api/v1/device/classifications', self::CLIP, ['X-Device-Code' => 'DEV-1001'])
            ->assertUnauthorized()->assertExactJson(['message' => 'مفتاح تعريف الجهاز مفقود.']);
    }

    public function test_tc26_wrong_key_or_unknown_device_is_rejected(): void
    {
        $this->postJson('/api/v1/device/classifications', self::CLIP, ['X-Device-Code' => 'DEV-1001', 'X-Device-Key' => 'nope'])
            ->assertUnauthorized()->assertExactJson(['message' => 'مفتاح تعريف الجهاز غير صالح.']);
        $this->postJson('/api/v1/device/classifications', self::CLIP, ['X-Device-Code' => 'DEV-0000', 'X-Device-Key' => $this->headers['X-Device-Key']])
            ->assertUnauthorized()->assertExactJson(['message' => 'مفتاح تعريف الجهاز غير صالح.']);
        $this->assertNull($this->device->fresh()->last_seen_at);
    }

    public function test_bearer_token_is_accepted_as_the_key(): void
    {
        $this->postJson('/api/v1/device/classifications', self::CLIP, ['X-Device-Code' => 'DEV-1001', 'Authorization' => 'Bearer '.$this->headers['X-Device-Key']])
            ->assertOk();
    }

    public function test_a_clip_marks_the_device_as_seen(): void
    {
        // FR-13: the connection state is driven by the last clip the unit sent.
        $this->classify(['label' => 'normal', 'confidence' => 0.9])->assertOk();

        $this->assertNotNull($this->device->fresh()->last_seen_at);
    }

    public function test_there_is_no_heartbeat_endpoint(): void
    {
        $this->postJson('/api/v1/device/heartbeat', [], $this->headers)->assertNotFound();
        $this->assertNull($this->device->fresh()->last_seen_at);
    }

    public function test_tc14_clip_of_5_seconds_is_accepted_and_5_1_rejected(): void
    {
        $this->classify(['label' => 'normal', 'confidence' => 0.9, 'clip_seconds' => 5])->assertOk();
        $this->classify(['label' => 'normal', 'confidence' => 0.9, 'clip_seconds' => 5.1])
            ->assertUnprocessable()->assertJsonValidationErrors('clip_seconds');
    }

    public function test_tc21_confidence_outside_zero_to_one_is_rejected(): void
    {
        foreach ([1.4, -0.1, 'high'] as $confidence) {
            $this->classify(['confidence' => $confidence])->assertUnprocessable()->assertJsonValidationErrors('confidence');
        }
        $this->classify(['label' => 'maybe'])->assertUnprocessable()->assertJsonValidationErrors('label');
        $this->assertSame(0, SeizureEvent::query()->count());
    }

    public function test_tc22_abnormal_at_0_8_is_saved(): void
    {
        $this->classify(['confidence' => 0.8])->assertCreated()->assertJson(['seizure_recorded' => true]);

        $event = SeizureEvent::query()->sole();
        $this->assertSame($this->device->child_id, $event->child_id);
        $this->assertSame($this->device->id, $event->device_id);
        $this->assertSame('0.800', (string) $event->confidence_score);
    }

    public function test_fr07_every_abnormal_clip_at_or_above_the_threshold_is_saved(): void
    {
        foreach ([0.8, 0.9, 0.75] as $confidence) {
            $this->classify(['confidence' => $confidence])->assertCreated();
        }

        $this->assertSame(3, SeizureEvent::query()->count());
    }

    public function test_tc23_tc24_below_threshold_or_normal_is_not_a_seizure(): void
    {
        $this->classify(['label' => 'abnormal', 'confidence' => 0.5])->assertOk()->assertJson(['seizure_recorded' => false]);
        $this->classify(['label' => 'normal', 'confidence' => 0.95])->assertOk()->assertJson(['seizure_recorded' => false]);

        $this->assertSame(0, SeizureEvent::query()->count());
        $this->assertSame('normal', $this->device->fresh()->last_label->value);
    }

    public function test_tc25_threshold_itself_0_70_is_saved_and_0_69_is_not(): void
    {
        $this->classify(['confidence' => 0.70])->assertCreated();
        $this->classify(['confidence' => 0.69])->assertOk()->assertJson(['seizure_recorded' => false]);

        $this->assertSame(1, SeizureEvent::query()->count());
    }

    public function test_threshold_change_is_honoured_by_ingest(): void
    {
        config(['saby.seizure_threshold' => 0.60]);

        $this->classify(['confidence' => 0.65])->assertCreated();
        $this->assertSame('0.650', (string) SeizureEvent::query()->sole()->confidence_score);
    }

    public function test_fr06_only_normal_or_abnormal_labels_are_accepted(): void
    {
        foreach (['noise', 'invalid', 'maybe'] as $label) {
            $this->classify(['label' => $label])->assertUnprocessable()->assertJsonValidationErrors('label');
        }
        $this->classify(['label' => 'normal', 'confidence' => 0.95, 'verdict' => 'noise'])->assertOk();
        $this->assertSame('normal', $this->device->fresh()->last_label->value);
        $this->classify(['verdict' => 'unknown'])->assertUnprocessable()->assertJsonValidationErrors('verdict');
    }

    /* ---- optional episode rule (SABY_SEIZURE_RULE=episode) ---- */

    /** One clip every 15 s, as the bridge sends them: binary label plus the model's verdict. */
    private function clips(string ...$verdicts): array
    {
        config(['saby.seizure_rule' => 'episode']);

        return array_map(function (string $verdict): bool {
            $label = $verdict === 'abnormal' ? 'abnormal' : 'normal';
            $response = $this->classify(['label' => $label, 'confidence' => 0.8, 'verdict' => $verdict]);
            $this->travel(15)->seconds();

            return (bool) $response->json('seizure_recorded');
        }, $verdicts);
    }

    public function test_episode_rule_needs_two_of_the_last_three(): void
    {
        $this->assertSame([false, false, false], $this->clips('abnormal', 'normal', 'normal'));
        $this->assertSame([false, true], $this->clips('abnormal', 'abnormal'));
        $this->assertSame(1, SeizureEvent::query()->count());
    }

    public function test_episode_rule_extends_without_new_events_and_ends_after_60_seconds(): void
    {
        $this->assertSame([false, true, false, false, false], $this->clips('abnormal', 'abnormal', 'abnormal', 'normal', 'abnormal'));
        $this->clips('normal', 'normal', 'normal', 'normal', 'normal');
        $this->assertSame([false, true], $this->clips('abnormal', 'abnormal'));
        $this->assertSame(2, SeizureEvent::query()->count());
    }

    public function test_episode_rule_ignores_noise_and_invalid(): void
    {
        $this->assertSame([false, false, false, false], $this->clips('noise', 'invalid', 'noise', 'invalid'));
        $this->assertSame([false, false, true], $this->clips('abnormal', 'noise', 'abnormal'));
        $this->assertSame([false, false], $this->clips('noise', 'abnormal'));
        $this->assertSame(1, SeizureEvent::query()->count());
    }

    public function test_episode_rule_forgets_old_verdicts(): void
    {
        $this->clips('abnormal');
        $this->travel(10)->minutes();
        $this->assertSame([false], $this->clips('abnormal'));
    }

    public function test_unlinked_device_updates_its_state_but_records_no_seizure(): void
    {
        $this->device->forceFill(['child_id' => null])->save();

        $this->classify(['confidence' => 0.95])->assertOk()->assertJson(['seizure_recorded' => false]);
        $this->assertSame(0, SeizureEvent::query()->count());
        $this->assertSame('abnormal', $this->device->fresh()->last_label->value);
    }

    public function test_failed_key_attempts_are_rate_limited_too(): void
    {
        $bad = ['X-Device-Code' => 'DEV-1001', 'X-Device-Key' => 'guess'];
        for ($i = 0; $i < 120; $i++) {
            $this->postJson('/api/v1/device/classifications', self::CLIP, $bad)->assertUnauthorized();
        }

        $this->postJson('/api/v1/device/classifications', self::CLIP, $bad)->assertTooManyRequests();
    }

    public function test_nfr05_no_audio_is_stored_anywhere_in_the_schema(): void
    {
        foreach (['users', 'children', 'devices', 'seizure_events'] as $table) {
            foreach (Schema::getColumns($table) as $column) {
                $this->assertDoesNotMatchRegularExpression('/audio|wav|clip|pcm|recording|blob/i', $column['name'], "{$table}.{$column['name']}");
                $this->assertStringNotContainsStringIgnoringCase('blob', $column['type_name'], "{$table}.{$column['name']}");
            }
        }

        $this->classify(['confidence' => 0.9, 'audio' => base64_encode(random_bytes(64))])->assertCreated();
        $this->assertSame(
            ['child_id', 'confidence_score', 'created_at', 'detected_at', 'device_id', 'id', 'note', 'updated_at'],
            collect(SeizureEvent::query()->sole()->getAttributes())->keys()->sort()->values()->all(),
        );
    }
}
