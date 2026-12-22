<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Devices\RegisterDeviceAction;
use App\Models\Child;
use App\Models\Device;
use App\Models\SeizureEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-12, FR-14, FR-16, FR-17: TC-35, TC-38, TC-42, TC-43, TC-44. */
final class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function family(string $email = 'huda@example.com', string $child = 'ريم'): array
    {
        $parent = User::factory()->create(['name' => 'هدى علي', 'email' => $email]);
        $kid = $parent->children()->create(['name' => $child, 'birth_date' => now()->subMonths(5)->toDateString()]);

        return [$parent, $kid];
    }

    public function test_tc35_users_table_lists_a_new_parent_and_child(): void
    {
        $this->family();

        // The table is rendered by Alpine from this JSON (UI-07).
        $users = $this->actingAs($this->admin)->get('/admin/users')->assertOk()->viewData('users');
        $huda = collect($users)->firstWhere('email', 'huda@example.com');

        $this->assertNotNull($huda);
        $this->assertSame('هدى علي', $huda['name']);
        $this->assertSame('active', $huda['status']);
        $this->assertSame(['ريم'], collect($huda['children'])->pluck('name')->all());
        $this->assertNull(collect($users)->firstWhere('email', $this->admin->email), 'admins are not listed');
    }

    public function test_tc38_parent_cannot_reach_administration(): void
    {
        [$parent] = $this->family();

        $this->actingAs($parent)->get('/admin')->assertRedirect(route('parent.dashboard'));
        $this->actingAs($parent)->get('/admin/users')->assertRedirect(route('parent.dashboard'));
        foreach (['/live/admin/stats', '/live/admin/devices'] as $url) {
            $this->actingAs($parent)->getJson($url)->assertForbidden();
            // polled without an Accept header (fetch defaults): still JSON, not a redirect
            $this->actingAs($parent)->get($url)->assertForbidden();
        }
    }

    public function test_admin_cannot_open_parent_pages(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertRedirect(route('admin.overview'));
        $this->actingAs($this->admin)->getJson('/live/seizures')->assertForbidden();
    }

    public function test_tc42_stats_match_the_database(): void
    {
        [, $kid] = $this->family();
        $this->family('b2@example.com', 'سند');
        $device = app(RegisterDeviceAction::class)->execute('DEV-1001')['device'];
        $device->forceFill(['child_id' => $kid->id, 'last_seen_at' => now()])->save();
        app(RegisterDeviceAction::class)->execute('DEV-1002');
        $kid->seizureEvents()->create(['detected_at' => now(), 'confidence_score' => 0.9]);

        $this->actingAs($this->admin)->getJson('/live/admin/stats')->assertOk()
            ->assertJsonPath('parents', User::query()->where('role', 'parent')->count())
            ->assertJsonPath('children', Child::query()->count())
            ->assertJsonPath('devices', Device::query()->count())
            ->assertJsonPath('seizures', SeizureEvent::query()->count())
            ->assertJsonPath('parents', 2)->assertJsonPath('children', 2)->assertJsonPath('devices', 2)->assertJsonPath('seizures', 1);
    }

    public function test_tc43_suspend_and_reactivate(): void
    {
        [$parent] = $this->family('p8@example.com');

        $this->actingAs($this->admin)->patchJson(route('admin.users.status', $parent), ['status' => 'suspended'])
            ->assertOk()->assertJsonPath('status', 'suspended');
        $this->actingAs($this->admin)->patchJson(route('admin.users.status', $parent), ['status' => 'deleted'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->actingAs($this->admin)->patchJson(route('admin.users.status', $parent), ['status' => 'active'])
            ->assertOk()->assertJsonPath('status', 'active');
    }

    public function test_tc43_admin_cannot_suspend_or_delete_an_admin(): void
    {
        $this->actingAs($this->admin)->patchJson(route('admin.users.status', $this->admin), ['status' => 'suspended'])->assertForbidden();
        $this->actingAs($this->admin)->deleteJson(route('admin.users.destroy', $this->admin))->assertForbidden();
        $this->assertSame('active', $this->admin->fresh()->status->value);
    }

    public function test_tc44_deleting_a_parent_removes_children_and_events_and_frees_devices(): void
    {
        [$parent, $kid] = $this->family('b2@example.com');
        $device = app(RegisterDeviceAction::class)->execute('DEV-1001')['device'];
        $device->forceFill(['child_id' => $kid->id])->save();
        $kid->seizureEvents()->create(['detected_at' => now(), 'confidence_score' => 0.9, 'device_id' => $device->id]);

        $this->actingAs($this->admin)->deleteJson(route('admin.users.destroy', $parent))
            ->assertOk()->assertExactJson(['message' => 'تم حذف الحساب.']);

        $this->assertDatabaseMissing('users', ['email' => 'b2@example.com']);
        $this->assertSame(0, Child::query()->count());
        $this->assertSame(0, SeizureEvent::query()->count());
        $this->assertNull($device->fresh()->child_id);
        $this->assertNull(collect($this->actingAs($this->admin)->get('/admin/users')->viewData('users'))->firstWhere('email', 'b2@example.com'));
    }

    public function test_tc36_devices_feed_uses_the_two_minute_window(): void
    {
        $device = app(RegisterDeviceAction::class)->execute('DEV-1001')['device'];

        $device->forceFill(['last_seen_at' => now()->subSeconds(118)])->save();
        $this->actingAs($this->admin)->getJson('/live/admin/devices')->assertJsonPath('0.online', true);

        $device->forceFill(['last_seen_at' => now()->subSeconds(122)])->save();
        $this->actingAs($this->admin)->getJson('/live/admin/devices')->assertJsonPath('0.online', false);
    }

    public function test_admin_pages_render(): void
    {
        $device = app(RegisterDeviceAction::class)->execute('DEV-1001')['device'];

        foreach (['/admin', '/admin/users', '/admin/devices'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
        // no per-device page in the SRS
        $this->actingAs($this->admin)->get('/admin/devices/'.$device->id)->assertNotFound();
    }

    public function test_admin_pages_carry_no_features_beyond_the_srs(): void
    {
        app(RegisterDeviceAction::class)->execute('DEV-1001');

        foreach (['/admin', '/admin/users', '/admin/devices'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk()
                ->assertDontSee('النوبات المكتشفة')
                ->assertDontSee('نوبات آخر 7 أيام');
        }
    }

    public function test_users_and_devices_tables_have_a_search_field(): void
    {
        app(RegisterDeviceAction::class)->execute('DEV-1001');

        $this->actingAs($this->admin)->get('/admin/users')->assertOk()
            ->assertSee('aria-label="بحث في المستخدمين"', false)
            ->assertSee('بحث بالاسم أو البريد أو الجهاز…');
        foreach (['/admin/devices', '/admin'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk()
                ->assertSee('aria-label="بحث في الأجهزة"', false)
                ->assertSee('بحث برقم الجهاز أو الطفل أو ولي الأمر…');
        }
    }

    public function test_fr16_stats_are_plain_counts(): void
    {
        $this->actingAs($this->admin)->getJson('/live/admin/stats')->assertOk()
            ->assertExactJson(['parents' => 0, 'children' => 0, 'devices' => 0, 'online_devices' => 0, 'seizures' => 0]);
    }
}
