<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Devices\RegisterDeviceAction;
use App\Models\Child;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-08 / FR-11 / UC-USR-03: TC-27, TC-29, TC-34, TC-40, TC-41. */
final class LiveStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    private Child $child;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parent = User::factory()->create();
        $this->child = $this->parent->children()->create(['name' => 'آدم', 'birth_date' => now()->subMonths(7)->toDateString()]);
    }

    private function linkedDevice(array $state = []): Device
    {
        $device = app(RegisterDeviceAction::class)->execute('DEV-1001')['device'];
        $device->forceFill(['child_id' => $this->child->id] + $state)->save();

        return $device;
    }

    private function liveStatus(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->parent)->getJson(route('live.child.status', $this->child))->assertOk();
    }

    public function test_child_without_device_is_unlinked(): void
    {
        $this->liveStatus()->assertJsonPath('state', 'unlinked')->assertJsonPath('device', null)->assertJsonPath('is_seizure', false);
    }

    public function test_linked_device_without_classification_is_waiting(): void
    {
        $this->linkedDevice();

        $this->liveStatus()->assertJsonPath('state', 'waiting')->assertJsonPath('device.online', false)->assertJsonPath('device.last_seen_at', null);
    }

    public function test_tc27_status_reflects_the_last_classification(): void
    {
        $this->linkedDevice(['last_label' => 'normal', 'last_confidence' => 0.88, 'last_classified_at' => now(), 'last_seen_at' => now()]);

        $this->liveStatus()
            ->assertJsonPath('state', 'normal')
            ->assertJsonPath('label', 'طبيعي')
            ->assertJsonPath('confidence', 0.88)
            ->assertJsonPath('is_seizure', false)
            ->assertJsonPath('threshold', 0.7)
            ->assertJsonPath('seizure_rule', 'العتبة 70%')
            ->assertJsonPath('device.online', true);
    }

    public function test_tc29_abnormal_below_threshold_is_a_warning_not_a_seizure(): void
    {
        $this->linkedDevice(['last_label' => 'abnormal', 'last_confidence' => 0.5, 'last_classified_at' => now(), 'last_seen_at' => now()]);

        $this->liveStatus()->assertJsonPath('state', 'abnormal')->assertJsonPath('is_seizure', false)->assertJsonPath('latest_seizure', null);
    }

    public function test_seizure_flag_uses_the_configured_threshold(): void
    {
        $this->linkedDevice(['last_label' => 'abnormal', 'last_confidence' => 0.65, 'last_classified_at' => now()]);

        $this->liveStatus()->assertJsonPath('is_seizure', false);
        config(['saby.seizure_threshold' => 0.6]);
        $this->liveStatus()->assertJsonPath('is_seizure', true)->assertJsonPath('threshold', 0.6);
    }

    public function test_optional_episode_rule_keeps_the_seizure_flag_while_the_episode_is_open(): void
    {
        config(['saby.seizure_rule' => 'episode']);
        $this->linkedDevice(['last_label' => 'normal', 'last_confidence' => 0.9, 'last_classified_at' => now(), 'episode_last_abnormal_at' => now()->subSeconds(30)]);

        $this->liveStatus()->assertJsonPath('state', 'normal')->assertJsonPath('is_seizure', true)->assertJsonPath('threshold', null)
            ->assertJsonPath('seizure_rule', '2 من آخر 3 مقاطع غير طبيعية');
        $this->travel(31)->seconds();
        $this->liveStatus()->assertJsonPath('is_seizure', false);
    }

    public function test_counts_only_the_last_seven_days(): void
    {
        $this->child->seizureEvents()->create(['detected_at' => now()->subDays(2), 'confidence_score' => 0.8]);
        $this->child->seizureEvents()->create(['detected_at' => now()->subDays(8), 'confidence_score' => 0.9]);

        $this->liveStatus()->assertJsonPath('seizures_last_7_days', 1)->assertJsonPath('latest_seizure.confidence', 0.8);
    }

    public function test_tc34_log_is_newest_first_with_date_and_time(): void
    {
        $this->child->seizureEvents()->create(['detected_at' => now()->subDays(3)->setTime(2, 41), 'confidence_score' => 0.91]);
        $newest = $this->child->seizureEvents()->create(['detected_at' => now()->subHour(), 'confidence_score' => 0.77]);

        $this->actingAs($this->parent)->getJson(route('live.seizures'))->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $newest->id)
            ->assertJsonPath('1.time', '02:41 ص');
        $this->actingAs($this->parent)->getJson(route('live.seizures').'?limit=1')->assertJsonCount(1);
    }

    public function test_tc40_note_is_saved_and_shown_in_the_log(): void
    {
        $event = $this->child->seizureEvents()->create(['detected_at' => now(), 'confidence_score' => 0.8]);

        $this->actingAs($this->parent)->patchJson(route('parent.seizures.note', $event), ['note' => '  بعد الرضاعة مباشرة  '])
            ->assertOk()->assertJsonPath('note', 'بعد الرضاعة مباشرة');
        $this->actingAs($this->parent)->get('/seizures')->assertOk()->assertSee('بعد الرضاعة مباشرة');
    }

    public function test_tc41_whitespace_note_is_rejected_and_old_note_kept(): void
    {
        $event = $this->child->seizureEvents()->create(['detected_at' => now(), 'confidence_score' => 0.8, 'note' => 'قديمة']);

        $this->actingAs($this->parent)->patchJson(route('parent.seizures.note', $event), ['note' => '   '])
            ->assertUnprocessable()->assertJsonValidationErrors(['note' => 'اكتب نص الملاحظة قبل الحفظ.']);
        $this->assertSame('قديمة', $event->fresh()->note);
    }

    public function test_note_longer_than_500_characters_is_rejected(): void
    {
        $event = $this->child->seizureEvents()->create(['detected_at' => now(), 'confidence_score' => 0.8]);

        $this->actingAs($this->parent)->patchJson(route('parent.seizures.note', $event), ['note' => str_repeat('م', 501)])
            ->assertUnprocessable()->assertJsonValidationErrors('note');
    }
}
