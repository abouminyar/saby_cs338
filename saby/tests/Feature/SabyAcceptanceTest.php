<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Devices\RegisterDeviceAction;
use App\DTOs\BridgeCommandResultData;
use App\DTOs\DeviceTelemetryData;
use App\DTOs\DeviceTestResultData;
use App\DTOs\WifiCredentialsData;
use App\Models\Child;
use App\Models\Device;
use App\Models\SeizureEvent;
use App\Models\User;
use App\Services\MacBridge\Contracts\MacBridgeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Maps to the acceptance criteria (AC-xx / TC-xx) in the SRS, section 7. */
final class SabyAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private function parentWithChild(): array
    {
        $parent = User::factory()->create();
        $child = $parent->children()->create(['name' => 'آدم', 'birth_date' => now()->subMonths(6)->toDateString()]);

        return [$parent, $child];
    }

    /** @return array{device: Device, key: string} */
    private function device(string $code = 'DEV-1001'): array
    {
        return app(RegisterDeviceAction::class)->execute($code);
    }

    private function bindBridge(?string $code = null): void
    {
        $this->app->instance(MacBridgeGateway::class, new class($code) implements MacBridgeGateway
        {
            public function __construct(private ?string $code) {}

            public function telemetry(): DeviceTelemetryData
            {
                return $this->code === null ? DeviceTelemetryData::unreachable() : new DeviceTelemetryData(
                    true, $this->code, true, false, null, '172.20.10.5', 1200, 3, false, 0, 'CNN14 ready', null, now()->toImmutable(),
                );
            }

            public function startTest(): DeviceTestResultData
            {
                return new DeviceTestResultData(true, 'بدأ التسجيل');
            }

            public function stopTest(): bool
            {
                return true;
            }

            public function setMonitoring(bool $enabled): BridgeCommandResultData
            {
                return new BridgeCommandResultData(true, $enabled ? 'on' : 'off');
            }

            public function configureWifi(WifiCredentialsData $credentials): BridgeCommandResultData
            {
                return new BridgeCommandResultData(true, 'saved '.$credentials->ssid);
            }
        });
    }

    public function test_ac01_login_routes_each_role_and_rejects_bad_credentials(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'secret-123']);
        $parent = User::factory()->create(['password' => 'secret-123']);

        $this->post('/login', ['email' => $parent->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $parent->email, 'password' => 'secret-123'])->assertRedirect(route('parent.dashboard'));
        $this->post('/logout');
        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-123'])->assertRedirect(route('admin.overview'));
    }

    public function test_ac02_tc03_registration_hashes_password_and_rejects_duplicate_email(): void
    {
        $payload = ['name' => 'سلمى', 'email' => 'salma@example.com', 'password' => 'password1', 'child_name' => 'آدم', 'child_birth_date' => now()->subMonths(3)->toDateString()];

        $this->post('/register', $payload)->assertRedirect(route('parent.dashboard'));
        $user = User::query()->where('email', 'salma@example.com')->firstOrFail();
        $this->assertNotSame('password1', $user->password);
        $this->assertTrue(Hash::check('password1', $user->password));
        $this->assertSame('آدم', $user->children()->first()?->name);

        $this->post('/logout');
        $this->post('/register', $payload)->assertSessionHasErrors('email');
        $this->assertSame(1, User::query()->where('email', 'salma@example.com')->count());
    }

    public function test_ac03_link_device_accepts_registered_code_only(): void
    {
        [$parent, $child] = $this->parentWithChild();
        $this->device('DEV-1001');

        $this->actingAs($parent)->post('/device', ['child_id' => $child->id, 'device_code' => 'DEV-9999'])->assertSessionHasErrors('device_code');
        $this->actingAs($parent)->post('/device', ['child_id' => $child->id, 'device_code' => 'dev-1001'])->assertSessionHasNoErrors();
        $this->assertSame($child->id, Device::query()->where('device_code', 'DEV-1001')->value('child_id'));
    }

    public function test_tc04_device_api_rejects_missing_or_wrong_key(): void
    {
        ['device' => $device] = $this->device();

        $clip = ['label' => 'normal', 'confidence' => 0.9];
        $this->postJson('/api/v1/device/classifications', $clip)->assertUnauthorized();
        $this->postJson('/api/v1/device/classifications', $clip, ['X-Device-Code' => $device->device_code, 'X-Device-Key' => 'nope'])->assertUnauthorized();
    }

    public function test_ac07_ac10_only_abnormal_at_or_above_threshold_is_saved(): void
    {
        [, $child] = $this->parentWithChild();
        ['device' => $device, 'key' => $key] = $this->device();
        $device->forceFill(['child_id' => $child->id])->save();
        $headers = ['X-Device-Code' => $device->device_code, 'X-Device-Key' => $key];

        $this->postJson('/api/v1/device/classifications', ['label' => 'abnormal', 'confidence' => 0.5], $headers)
            ->assertOk()->assertJson(['seizure_recorded' => false]);
        $this->postJson('/api/v1/device/classifications', ['label' => 'normal', 'confidence' => 0.9, 'verdict' => 'noise'], $headers)
            ->assertOk()->assertJson(['seizure_recorded' => false]);
        $this->postJson('/api/v1/device/classifications', ['label' => 'normal', 'confidence' => 0.95], $headers)
            ->assertOk()->assertJson(['seizure_recorded' => false]);
        $this->postJson('/api/v1/device/classifications', ['label' => 'abnormal', 'confidence' => 0.8], $headers)
            ->assertCreated()->assertJson(['seizure_recorded' => true]);

        $this->assertSame(1, SeizureEvent::query()->count());
        $event = SeizureEvent::query()->firstOrFail();
        $this->assertSame($child->id, $event->child_id);
        $this->assertSame('0.800', (string) $event->confidence_score);

        $device->refresh();
        $this->assertSame('abnormal', $device->last_label?->value);
        $this->assertNotNull($device->last_seen_at);
    }

    public function test_classification_rejects_out_of_range_confidence(): void
    {
        ['device' => $device, 'key' => $key] = $this->device();

        $this->postJson('/api/v1/device/classifications', ['label' => 'abnormal', 'confidence' => 1.4], ['X-Device-Code' => $device->device_code, 'X-Device-Key' => $key])
            ->assertUnprocessable()->assertJsonValidationErrors('confidence');
    }

    public function test_ac08_live_status_reflects_latest_classification(): void
    {
        [$parent, $child] = $this->parentWithChild();
        ['device' => $device, 'key' => $key] = $this->device();
        $device->forceFill(['child_id' => $child->id])->save();

        $this->postJson('/api/v1/device/classifications', ['label' => 'abnormal', 'confidence' => 0.91], ['X-Device-Code' => $device->device_code, 'X-Device-Key' => $key]);

        $this->actingAs($parent)->getJson(route('live.child.status', $child))
            ->assertOk()
            ->assertJsonPath('state', 'abnormal')
            ->assertJsonPath('is_seizure', true)
            ->assertJsonPath('device.online', true)
            ->assertJsonPath('latest_seizure.confidence', 0.91);
    }

    public function test_ac14_parents_cannot_reach_admin_or_other_families(): void
    {
        [$parent] = $this->parentWithChild();
        [, $otherChild] = $this->parentWithChild();
        $otherEvent = $otherChild->seizureEvents()->create(['detected_at' => now(), 'confidence_score' => 0.9]);

        $this->actingAs($parent)->get('/admin')->assertRedirect(route('parent.dashboard'));
        $this->actingAs($parent)->getJson('/live/admin/stats')->assertForbidden();
        $this->actingAs($parent)->getJson(route('live.child.status', $otherChild))->assertForbidden();
        $this->actingAs($parent)->patchJson(route('parent.seizures.note', $otherEvent), ['note' => 'x'])->assertForbidden();
        $this->actingAs($parent)->getJson(route('live.seizures'))->assertOk()->assertJsonCount(0);
        $this->get('/logout')->assertStatus(405);
        auth()->logout();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_ac11_ac15_log_is_newest_first_and_notes_are_saved(): void
    {
        [$parent, $child] = $this->parentWithChild();
        $old = $child->seizureEvents()->create(['detected_at' => now()->subDays(3), 'confidence_score' => 0.75]);
        $new = $child->seizureEvents()->create(['detected_at' => now()->subHour(), 'confidence_score' => 0.85]);

        $this->actingAs($parent)->getJson(route('live.seizures'))->assertJsonPath('0.id', $new->id)->assertJsonPath('1.id', $old->id);

        $this->actingAs($parent)->patchJson(route('parent.seizures.note', $old), ['note' => '   '])->assertJsonValidationErrors('note');
        $this->actingAs($parent)->patchJson(route('parent.seizures.note', $old), ['note' => 'بعد الرضاعة'])->assertOk()->assertJsonPath('note', 'بعد الرضاعة');
    }

    public function test_ac16_ac17_admin_stats_suspend_and_delete(): void
    {
        $admin = User::factory()->admin()->create();
        [$parent, $child] = $this->parentWithChild();
        $child->seizureEvents()->create(['detected_at' => now(), 'confidence_score' => 0.9]);
        $parent->forceFill(['password' => 'secret-123'])->save();

        $this->actingAs($admin)->getJson('/live/admin/stats')->assertOk()
            ->assertJsonPath('parents', 1)->assertJsonPath('children', 1)->assertJsonPath('seizures', 1);

        $this->actingAs($admin)->patchJson(route('admin.users.status', $parent), ['status' => 'suspended'])->assertOk()->assertJsonPath('status', 'suspended');
        $this->actingAs($admin)->patchJson(route('admin.users.status', $admin), ['status' => 'suspended'])->assertForbidden();
        auth()->logout();
        $this->post('/login', ['email' => $parent->email, 'password' => 'secret-123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)->deleteJson(route('admin.users.destroy', $parent))->assertOk();
        $this->assertModelMissing($parent);
        $this->assertSame(0, Child::query()->count());
    }

    public function test_ac13_device_goes_offline_after_two_minutes(): void
    {
        $admin = User::factory()->admin()->create();
        ['device' => $device] = $this->device();
        $device->forceFill(['last_seen_at' => now()->subSeconds(90)])->save();
        $this->actingAs($admin)->getJson('/live/admin/devices')->assertJsonPath('0.online', true);

        $device->forceFill(['last_seen_at' => now()->subSeconds(121)])->save();
        $this->actingAs($admin)->getJson('/live/admin/devices')->assertJsonPath('0.online', false);
    }

    public function test_device_mockup_feed_merges_mac_bridge_telemetry(): void
    {
        [$parent, $child] = $this->parentWithChild();
        ['device' => $device] = $this->device('SABY-8C82B6');
        $device->forceFill(['child_id' => $child->id])->save();

        $this->bindBridge('SABY-8C82B6');
        $this->actingAs($parent)->getJson(route('live.device', $device))->assertOk()
            ->assertJsonPath('bridge.reachable', true)
            ->assertJsonPath('live.streaming', true)
            ->assertJsonPath('live.ip', '172.20.10.5');
        $this->actingAs($parent)->postJson(route('live.device.test', $device))->assertOk()->assertJsonPath('ok', true);
    }

    public function test_device_test_refuses_when_another_unit_is_attached(): void
    {
        $admin = User::factory()->admin()->create();
        ['device' => $device] = $this->device('DEV-1002');
        cache()->flush();
        $this->bindBridge('SABY-8C82B6');

        $this->actingAs($admin)->getJson(route('live.device', $device))->assertJsonPath('live', null);
        $this->actingAs($admin)->postJson(route('live.device.test', $device))->assertStatus(409);
    }

    public function test_pages_render(): void
    {
        $this->bindBridge(null);
        $admin = User::factory()->admin()->create();
        [$parent, $child] = $this->parentWithChild();
        ['device' => $device] = $this->device();
        $device->forceFill(['child_id' => $child->id])->save();
        $child->seizureEvents()->create(['detected_at' => now(), 'confidence_score' => 0.9, 'note' => 'ملاحظة']);

        $this->get('/login')->assertOk()->assertSee('مرحبًا بعودتك');
        $this->get('/register')->assertOk();
        foreach (['/dashboard', '/seizures', '/device'] as $url) {
            $this->actingAs($parent)->get($url)->assertOk()->assertSee('أداة مساندة');
        }
        foreach (['/admin', '/admin/users', '/admin/devices'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_wifi_setup_requires_usb_attached_unit_and_valid_input(): void
    {
        $admin = User::factory()->admin()->create();
        ['device' => $device] = $this->device('SABY-8C82B6');
        cache()->flush();
        $this->bindBridge('SABY-8C82B6'); // streaming over Wi-Fi, not USB

        $this->actingAs($admin)->postJson(route('live.device.wifi', $device), ['ssid' => 'Home', 'password' => 'short'])
            ->assertJsonValidationErrors('password');
        $this->actingAs($admin)->postJson(route('live.device.wifi', $device), ['ssid' => 'Home', 'password' => 'long-enough'])
            ->assertStatus(409);
    }

    public function test_parent_can_toggle_monitoring_of_own_attached_device_only(): void
    {
        [$parent, $child] = $this->parentWithChild();
        [$other] = $this->parentWithChild();
        ['device' => $device] = $this->device('SABY-8C82B6');
        $device->forceFill(['child_id' => $child->id])->save();
        cache()->flush();
        $this->bindBridge('SABY-8C82B6');

        $this->actingAs($parent)->postJson(route('live.device.monitoring', $device), ['enabled' => false])
            ->assertOk()->assertJsonPath('message', 'off');
        $this->actingAs($parent)->postJson(route('live.device.monitoring', $device), [])->assertJsonValidationErrors('enabled');
        $this->actingAs($other)->postJson(route('live.device.monitoring', $device), ['enabled' => true])->assertForbidden();
    }
}
