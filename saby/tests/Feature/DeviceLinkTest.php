<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Devices\RegisterDeviceAction;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-03 / UC-USR-02: TC-10, TC-11, TC-12. */
final class DeviceLinkTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['DEV-1001', 'DEV-1002'] as $code) {
            app(RegisterDeviceAction::class)->execute($code);
        }
        $this->parent = User::factory()->create(['name' => 'هدى علي']);
    }

    private function child(User $parent, string $name = 'ريم'): \App\Models\Child
    {
        return $parent->children()->create(['name' => $name, 'birth_date' => now()->subMonths(4)->toDateString()]);
    }

    public function test_tc10_lowercase_code_links_and_shows_exact_success_message(): void
    {
        $child = $this->child($this->parent);

        $this->actingAs($this->parent)->post('/device', ['child_id' => $child->id, 'device_code' => '  dev-1002 '])
            ->assertRedirect(route('parent.device'))
            ->assertSessionHas('success', 'تم ربط الجهاز DEV-1002 بنجاح. ستُنسب أحداث هذا الجهاز إلى ريم.');

        $this->assertSame($child->id, Device::query()->where('device_code', 'DEV-1002')->value('child_id'));
        $this->actingAs($this->parent)->get('/device')->assertSee('تم ربط الجهاز DEV-1002 بنجاح. ستُنسب أحداث هذا الجهاز إلى ريم.');
    }

    public function test_tc11_unregistered_code_is_rejected(): void
    {
        $child = $this->child($this->parent);

        $this->actingAs($this->parent)->post('/device', ['child_id' => $child->id, 'device_code' => 'DEV-9999'])
            ->assertSessionHasErrors(['device_code' => 'رقم تعريف الجهاز غير صالح.']);
        $this->assertSame(0, Device::query()->whereNotNull('child_id')->count());
    }

    public function test_tc12_device_of_another_family_is_rejected(): void
    {
        $other = User::factory()->create();
        Device::query()->where('device_code', 'DEV-1001')->update(['child_id' => $this->child($other, 'ليان')->id]);
        $child = $this->child($this->parent);

        $this->actingAs($this->parent)->post('/device', ['child_id' => $child->id, 'device_code' => 'DEV-1001'])
            ->assertSessionHasErrors(['device_code' => 'هذا الجهاز مرتبط بطفل آخر.']);
        $this->assertNotSame($child->id, Device::query()->where('device_code', 'DEV-1001')->value('child_id'));
    }

    public function test_parent_cannot_link_to_a_child_of_another_family(): void
    {
        $foreignChild = $this->child(User::factory()->create(), 'ليان');

        $this->actingAs($this->parent)->post('/device', ['child_id' => $foreignChild->id, 'device_code' => 'DEV-1001'])
            ->assertSessionHasErrors(['child_id' => 'اختر طفلًا من أطفالك.']);
        $this->assertNull(Device::query()->where('device_code', 'DEV-1001')->value('child_id'));
    }

    public function test_relinking_a_child_releases_its_previous_device(): void
    {
        $child = $this->child($this->parent);
        $this->actingAs($this->parent)->post('/device', ['child_id' => $child->id, 'device_code' => 'DEV-1001']);
        $this->actingAs($this->parent)->post('/device', ['child_id' => $child->id, 'device_code' => 'DEV-1002']);

        $this->assertNull(Device::query()->where('device_code', 'DEV-1001')->value('child_id'));
        $this->assertSame($child->id, Device::query()->where('device_code', 'DEV-1002')->value('child_id'));
    }

    public function test_admin_cannot_use_the_parent_link_form(): void
    {
        $child = $this->child($this->parent);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/device', ['child_id' => $child->id, 'device_code' => 'DEV-1001'])
            ->assertRedirect(route('admin.overview'));
    }

    public function test_page_without_children_disables_the_form(): void
    {
        $this->actingAs($this->parent)->get('/device')->assertOk()
            ->assertSee('لا يوجد طفل مسجّل في حسابك؛ لا يمكن ربط جهاز قبل تسجيل طفل.')
            ->assertSee('disabled="disabled"', false);
    }

    public function test_linked_device_that_never_reported_says_so(): void
    {
        $child = $this->child($this->parent);
        Device::query()->where('device_code', 'DEV-1001')->update(['child_id' => $child->id]);

        $this->actingAs($this->parent)->get('/device')->assertOk()
            ->assertSee('لم يرسل أي بيانات بعد')
            ->assertDontSee('آخر إرسال لم يرسل');
    }
}
