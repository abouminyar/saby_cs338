<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Devices\RegisterDeviceAction;
use App\Models\Device;
use App\Models\User;
use App\Support\BridgeMessages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeMacBridge;
use Tests\TestCase;

/** Commands sent to the Mac bridge (FR-04): TC-15 … TC-18, TC-39. */
final class DeviceCommandsTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    private Device $attachedUnit;

    private Device $dev1002;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parent = User::factory()->create();
        $child = $this->parent->children()->create(['name' => 'آدم', 'birth_date' => now()->subMonths(7)->toDateString()]);
        $this->attachedUnit = app(RegisterDeviceAction::class)->execute('SABY-8C82B6')['device'];
        $this->attachedUnit->forceFill(['child_id' => $child->id])->save();
        $this->dev1002 = app(RegisterDeviceAction::class)->execute('DEV-1002')['device'];
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_tc16_bridge_down_every_command_reports_it(): void
    {
        foreach (['live.device.test' => [], 'live.device.stop' => [], 'live.device.monitoring' => ['enabled' => true]] as $route => $body) {
            $this->actingAs($this->parent)->postJson(route($route, $this->attachedUnit), $body)
                ->assertStatus(409)->assertJsonPath('ok', false)->assertJsonPath('message', BridgeMessages::UNREACHABLE);
        }
        $this->actingAs($this->parent)->getJson(route('live.device', $this->attachedUnit))
            ->assertOk()->assertJsonPath('bridge.reachable', false)->assertJsonPath('live', null);
        $this->actingAs($this->parent)->get('/dashboard')->assertOk();
        $this->assertSame([], $this->bridge->commands);
    }

    public function test_tc17_live_data_is_merged_for_the_attached_unit(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6'));

        $this->actingAs($this->parent)->getJson(route('live.device', $this->attachedUnit))->assertOk()
            ->assertJsonPath('bridge.reachable', true)
            ->assertJsonPath('live.streaming', true)
            ->assertJsonPath('live.ip', '172.20.10.5');
        $this->actingAs($this->parent)->postJson(route('live.device.test', $this->attachedUnit))->assertOk()->assertJsonPath('ok', true);
        $this->assertSame(['start'], $this->bridge->commands);
    }

    public function test_tc18_test_for_a_unit_not_attached_is_refused(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6'));

        $this->actingAs($this->admin())->getJson(route('live.device', $this->dev1002))->assertJsonPath('live', null);
        $this->actingAs($this->admin())->postJson(route('live.device.test', $this->dev1002))
            ->assertStatus(409)->assertJsonPath('message', 'الجهاز المتصل بهذا الحاسوب هو SABY-8C82B6 وليس DEV-1002.');
        $this->assertSame([], $this->bridge->commands);
    }

    public function test_stop_only_reaches_the_bridge_for_the_attached_unit(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6'));

        $this->actingAs($this->admin())->postJson(route('live.device.stop', $this->dev1002))->assertStatus(409);
        $this->assertSame([], $this->bridge->commands);

        $this->actingAs($this->parent)->postJson(route('live.device.stop', $this->attachedUnit))
            ->assertOk()->assertExactJson(['ok' => true, 'message' => 'تم إيقاف التسجيل.']);
        $this->assertSame(['stop'], $this->bridge->commands);
    }

    public function test_stop_failure_is_reported(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6', commandsSucceed: false));

        $this->actingAs($this->parent)->postJson(route('live.device.stop', $this->attachedUnit))
            ->assertStatus(409)->assertJsonPath('message', BridgeMessages::STOP_FAILED);
    }

    public function test_tc15_wifi_password_shorter_than_8_is_rejected(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6', usb: true));

        $this->actingAs($this->admin())->postJson(route('live.device.wifi', $this->attachedUnit), ['ssid' => 'Home', 'password' => 'short'])
            ->assertUnprocessable()->assertJsonValidationErrors(['password' => 'يجب أن يتكوّن كلمة مرور الشبكة من 8 أحرف على الأقل.']);
        $this->assertSame([], $this->bridge->commands);
    }

    public function test_tc15_wifi_needs_the_unit_on_usb(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6', usb: false));

        $this->actingAs($this->admin())->postJson(route('live.device.wifi', $this->attachedUnit), ['ssid' => 'Home', 'password' => 'long-enough'])
            ->assertStatus(409)->assertJsonPath('message', 'وصّل SABY-8C82B6 بهذا الحاسوب عبر USB أولًا.');
    }

    public function test_wifi_is_sent_when_on_usb(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6', usb: true));

        $this->actingAs($this->parent)->postJson(route('live.device.wifi', $this->attachedUnit), ['ssid' => ' Home ', 'password' => 'long-enough'])
            ->assertOk()->assertJsonPath('ok', true);
        $this->assertSame(['wifi:Home'], $this->bridge->commands);
    }

    public function test_wifi_fields_cannot_inject_serial_commands(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6', usb: true));

        foreach ([
            ['ssid' => "Home\nWIFI_RESET", 'password' => 'long-enough'],
            ['ssid' => 'Home|evil', 'password' => 'long-enough'],
            ['ssid' => 'Home', 'password' => "long-enough\nWIFI_RESET"],
            ['ssid' => 'Home', 'password' => 'long|enough'],
        ] as $payload) {
            $field = str_contains($payload['ssid'], 'Home') && strlen($payload['ssid']) === 4 ? 'password' : 'ssid';
            $this->actingAs($this->parent)->postJson(route('live.device.wifi', $this->attachedUnit), $payload)
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertSame([], $this->bridge->commands);
    }

    public function test_tc39_parent_cannot_control_another_familys_device(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6'));
        $stranger = User::factory()->create();

        foreach (['live.device.test' => [], 'live.device.stop' => [], 'live.device.monitoring' => ['enabled' => false], 'live.device.wifi' => ['ssid' => 'x', 'password' => 'long-enough']] as $route => $body) {
            $this->actingAs($stranger)->postJson(route($route, $this->attachedUnit), $body)->assertForbidden();
        }
        $this->actingAs($stranger)->getJson(route('live.device', $this->attachedUnit))->assertForbidden();
        $this->assertSame([], $this->bridge->commands);
    }

    public function test_monitoring_toggle_reaches_the_bridge(): void
    {
        $this->useBridge(new FakeMacBridge('SABY-8C82B6'));

        $this->actingAs($this->parent)->postJson(route('live.device.monitoring', $this->attachedUnit), ['enabled' => true])->assertOk();
        $this->actingAs($this->parent)->postJson(route('live.device.monitoring', $this->attachedUnit), ['enabled' => 'maybe'])->assertJsonValidationErrors('enabled');
        $this->assertSame(['monitor:on'], $this->bridge->commands);
    }
}
