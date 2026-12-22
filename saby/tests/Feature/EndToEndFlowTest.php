<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Devices\RegisterDeviceAction;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The whole journey over HTTP, in the order the use cases describe it:
 * UC-GEN-02 register → UC-USR-02 link → UC-SNS-01 ingest → UC-USR-03 status →
 * UC-USR-06/07 log + note → UC-ADM-03 stats → UC-ADM-04 suspend / delete.
 */
final class EndToEndFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_journey(): void
    {
        config(['saby.admin' => ['email' => 'admin@saby.test', 'password' => 'Admin#Flow2026']]);
        $this->seed(AdminSeeder::class);
        ['key' => $key] = app(RegisterDeviceAction::class)->execute('DEV-1002');
        $device = ['X-Device-Code' => 'DEV-1002', 'X-Device-Key' => $key];

        // register
        $this->post('/register', [
            'name' => 'هدى علي', 'email' => 'huda@example.com', 'password' => 'pass1234',
            'child_name' => 'ريم', 'child_birth_date' => now()->subMonths(4)->toDateString(),
        ])->assertRedirect(route('parent.dashboard'));
        $parent = User::query()->where('email', 'huda@example.com')->sole();
        $child = $parent->children()->sole();
        $this->get('/dashboard')->assertOk()->assertSee('أداة مساندة وليس تشخيصًا طبيًا');

        // link
        $this->post('/device', ['child_id' => $child->id, 'device_code' => 'dev-1002'])
            ->assertSessionHas('success', 'تم ربط الجهاز DEV-1002 بنجاح. ستُنسب أحداث هذا الجهاز إلى ريم.');
        $this->getJson(route('live.child.status', $child))->assertJsonPath('state', 'waiting');

        // ingest: a normal clip, then a seizure
        $this->postJson('/api/v1/device/classifications', ['label' => 'normal', 'confidence' => 0.92, 'clip_seconds' => 5], $device)->assertOk();
        $this->getJson(route('live.child.status', $child))->assertJsonPath('state', 'normal')->assertJsonPath('device.online', true);
        $this->postJson('/api/v1/device/classifications', ['label' => 'abnormal', 'confidence' => 0.84, 'clip_seconds' => 5], $device)->assertCreated();

        // status + log + note
        $status = $this->getJson(route('live.child.status', $child))
            ->assertJsonPath('state', 'abnormal')->assertJsonPath('is_seizure', true)->assertJsonPath('seizures_last_7_days', 1);
        $eventId = $status->json('latest_seizure.id');
        $this->getJson(route('live.seizures'))->assertJsonCount(1)->assertJsonPath('0.id', $eventId);
        $this->patchJson(route('parent.seizures.note', $eventId), ['note' => 'بعد الرضاعة مباشرة'])->assertOk();
        $this->post('/logout');

        // admin
        $this->post('/login', ['email' => 'admin@saby.test', 'password' => 'Admin#Flow2026'])->assertRedirect(route('admin.overview'));
        $this->getJson('/live/admin/stats')->assertJsonPath('parents', 1)->assertJsonPath('children', 1)->assertJsonPath('seizures', 1);
        $this->getJson('/live/admin/devices')->assertJsonPath('0.code', 'DEV-1002')->assertJsonPath('0.child', 'ريم')->assertJsonPath('0.online', true);
        $this->patchJson(route('admin.users.status', $parent), ['status' => 'suspended'])->assertOk();
        $this->post('/logout');

        $this->post('/login', ['email' => 'huda@example.com', 'password' => 'pass1234'])
            ->assertSessionHasErrors(['email' => 'هذا الحساب موقوف. تواصل مع مدير النظام.']);
        $this->assertGuest();

        $this->post('/login', ['email' => 'admin@saby.test', 'password' => 'Admin#Flow2026']);
        $this->deleteJson(route('admin.users.destroy', $parent))->assertOk()->assertJsonPath('message', 'تم حذف الحساب.');
        $this->getJson('/live/admin/stats')->assertJsonPath('parents', 0)->assertJsonPath('children', 0)->assertJsonPath('seizures', 0);

        // the unit is free again but still authenticates; it records no seizure without a child
        foreach ([0.95, 0.93] as $confidence) {
            $this->postJson('/api/v1/device/classifications', ['label' => 'abnormal', 'confidence' => $confidence], $device)
                ->assertOk()->assertJson(['seizure_recorded' => false]);
        }
    }
}
