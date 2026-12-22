<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-02 / AC-02: a parent can register more than one child; each one shows up for the parent and the admin. */
final class ChildRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_adds_a_second_child_who_appears_on_the_dashboard_and_for_the_admin(): void
    {
        $parent = User::factory()->create();
        $parent->children()->create(['name' => 'آدم', 'birth_date' => now()->subMonths(6)->toDateString()]);

        $this->actingAs($parent)->get('/children/create')->assertOk()->assertSee('تسجيل طفل جديد');

        $response = $this->actingAs($parent)->post('/children', [
            'child_name' => '  ريم  ',
            'child_birth_date' => now()->subMonths(2)->toDateString(),
        ]);

        $rim = $parent->children()->where('name', 'ريم')->sole();
        $response->assertRedirect(route('parent.dashboard', ['child' => $rim->id]))
            ->assertSessionHas('toast', 'تم تسجيل الطفل ريم. يمكنك الآن ربط جهاز استشعار به.');
        $this->assertSame(2, $parent->children()->count());

        $this->actingAs($parent)->get(route('parent.dashboard', ['child' => $rim->id]))->assertOk()->assertSee('ريم');
        $this->actingAs($parent)->get('/device')->assertOk()->assertSee('ريم');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertViewHas('users', fn (array $users): bool => collect($users)->flatMap(fn (array $u) => collect($u['children'])->pluck('name'))->contains('ريم'));
    }

    public function test_child_name_and_a_valid_birth_date_are_required(): void
    {
        $parent = User::factory()->create();

        $this->actingAs($parent)->post('/children', [])->assertSessionHasErrors(['child_name', 'child_birth_date']);
        $this->actingAs($parent)->post('/children', ['child_name' => 'سند', 'child_birth_date' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['child_birth_date' => 'تاريخ الميلاد لا يمكن أن يكون في المستقبل.']);
        $this->assertSame(0, $parent->children()->count());
    }

    public function test_admins_and_guests_cannot_register_children(): void
    {
        $admin = User::factory()->admin()->create();

        // FR-14: parent pages send an admin back to the admin area
        $this->actingAs($admin)->post('/children', ['child_name' => 'x', 'child_birth_date' => now()->toDateString()])->assertRedirect(route('admin.overview'));
        $this->actingAs($admin)->get('/children/create')->assertRedirect(route('admin.overview'));
        $this->assertSame(0, \App\Models\Child::query()->count());
        auth()->logout();
        $this->post('/children', ['child_name' => 'x', 'child_birth_date' => now()->toDateString()])->assertRedirect(route('login'));
    }

    public function test_parent_without_children_is_offered_the_add_child_page(): void
    {
        $parent = User::factory()->create();

        $this->actingAs($parent)->get('/dashboard')->assertOk()->assertSee(route('parent.children.create'), false);
    }
}
