<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** FR-01 / FR-02 / NFR-03: TC-01 … TC-09 and TC-43. */
final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const FAILED = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';

    private const SUSPENDED = 'هذا الحساب موقوف. تواصل مع مدير النظام.';

    /** @return array<string, string> */
    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'اختبار',
            'email' => 'p8@example.com',
            'password' => 'pass1234',
            'child_name' => 'سند',
            'child_birth_date' => now()->subMonths(6)->toDateString(),
        ], $overrides);
    }

    public function test_tc01_parent_login_opens_the_dashboard(): void
    {
        $parent = User::factory()->create(['email' => 'salma@example.com', 'password' => 'password']);

        $this->post('/login', ['email' => 'salma@example.com', 'password' => 'password'])->assertRedirect(route('parent.dashboard'));
        $this->assertAuthenticatedAs($parent);
    }

    public function test_tc02_admin_login_opens_administration(): void
    {
        User::factory()->admin()->create(['email' => 'admin@saby.test', 'password' => 'Admin#2026x']);

        $this->post('/login', ['email' => 'ADMIN@saby.test ', 'password' => 'Admin#2026x'])->assertRedirect(route('admin.overview'));
    }

    public function test_tc03_wrong_password_is_rejected_without_a_session(): void
    {
        User::factory()->create(['email' => 'salma@example.com', 'password' => 'password']);

        $this->from('/login')->post('/login', ['email' => 'salma@example.com', 'password' => 'wrong-pass'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => self::FAILED]);
        $this->assertGuest();
    }

    public function test_unknown_email_gets_the_same_message(): void
    {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'whatever1'])
            ->assertSessionHasErrors(['email' => self::FAILED]);
    }

    public function test_tc04_sixth_attempt_is_locked_out_even_with_the_right_password(): void
    {
        User::factory()->create(['email' => 'salma@example.com', 'password' => 'password']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'salma@example.com', 'password' => 'wrong-pass'])
                ->assertSessionHasErrors(['email' => self::FAILED]);
        }

        $response = $this->post('/login', ['email' => 'salma@example.com', 'password' => 'password']);
        $response->assertSessionHasErrors('email');
        $this->assertMatchesRegularExpression('/^محاولات كثيرة\. حاول بعد \d+ ثانية\.$/u', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_tc43_suspended_account_cannot_log_in(): void
    {
        User::factory()->suspended()->create(['email' => 'p8@example.com', 'password' => 'pass1234']);

        $this->post('/login', ['email' => 'p8@example.com', 'password' => 'pass1234'])
            ->assertSessionHasErrors(['email' => self::SUSPENDED]);
        $this->assertGuest();
    }

    public function test_suspended_status_is_not_revealed_without_the_password(): void
    {
        User::factory()->suspended()->create(['email' => 'p8@example.com', 'password' => 'pass1234']);

        $this->post('/login', ['email' => 'p8@example.com', 'password' => 'not-the-password'])
            ->assertSessionHasErrors(['email' => self::FAILED]);
    }

    public function test_suspension_ends_an_open_session(): void
    {
        $parent = User::factory()->create();
        $this->actingAs($parent)->get('/dashboard')->assertOk();

        $parent->forceFill(['status' => 'suspended'])->save();

        $this->actingAs($parent)->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => self::SUSPENDED]);
        $this->assertGuest();
    }

    public function test_suspension_ends_a_polling_session_with_json(): void
    {
        $parent = User::factory()->suspended()->create();

        $this->actingAs($parent)->get('/live/seizures')->assertUnauthorized()->assertJsonPath('message', self::SUSPENDED);
    }

    public function test_tc05_registration_creates_parent_and_child_and_signs_in(): void
    {
        $this->post('/register', $this->registration())->assertRedirect(route('parent.dashboard'));

        $user = User::query()->where('email', 'p8@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('parent', $user->role->value);
        $this->assertSame(['سند'], $user->children()->pluck('name')->all());
    }

    public function test_tc06_duplicate_email_is_rejected_with_exact_message(): void
    {
        User::factory()->create(['email' => 'p8@example.com']);

        $this->post('/register', $this->registration(['email' => 'P8@Example.com']))
            ->assertSessionHasErrors(['email' => 'هذا البريد مسجّل مسبقًا. استخدم بريدًا آخر.']);
        $this->assertSame(1, User::query()->count());
    }

    public function test_tc07_birth_date_today_is_accepted_and_tomorrow_rejected(): void
    {
        $this->post('/register', $this->registration(['email' => 'a@example.com', 'child_birth_date' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors(['child_birth_date' => 'تاريخ الميلاد لا يمكن أن يكون في المستقبل.']);
        $this->assertGuest();

        $this->post('/register', $this->registration(['email' => 'b@example.com', 'child_birth_date' => now()->toDateString()]))
            ->assertSessionHasNoErrors()->assertRedirect(route('parent.dashboard'));
    }

    public function test_tc08_password_of_7_characters_is_rejected_and_8_accepted(): void
    {
        $this->post('/register', $this->registration(['email' => 'p7@example.com', 'password' => 'pass123']))
            ->assertSessionHasErrors(['password' => 'يجب أن تتكوّن كلمة المرور من 8 أحرف على الأقل.']);
        $this->assertDatabaseMissing('users', ['email' => 'p7@example.com']);

        $this->post('/register', $this->registration(['email' => 'p8@example.com', 'password' => 'pass1234']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'p8@example.com']);
    }

    public function test_tc09_password_is_stored_hashed(): void
    {
        $this->post('/register', $this->registration());

        $hash = User::query()->where('email', 'p8@example.com')->value('password');
        $this->assertNotSame('pass1234', $hash);
        $this->assertStringStartsWith('$2y$', $hash);
        $this->assertTrue(Hash::check('pass1234', $hash));
    }

    public function test_validation_messages_are_arabic(): void
    {
        $this->post('/register', [])->assertSessionHasErrors([
            'name' => 'حقل الاسم مطلوب.',
            'email' => 'حقل البريد الإلكتروني مطلوب.',
            'child_name' => 'حقل اسم الطفل مطلوب.',
        ]);
        $this->post('/login', ['email' => 'not-an-email', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => 'يجب أن يكون البريد الإلكتروني بريدًا إلكترونيًا صالحًا.']);
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/register', $this->registration(['email' => "user{$i}@example.com"]));
            auth()->logout();
        }

        $this->post('/register', $this->registration(['email' => 'one-more@example.com']))->assertTooManyRequests();
        $this->assertDatabaseMissing('users', ['email' => 'one-more@example.com']);
    }

    public function test_logout_requires_post_and_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/logout')->assertMethodNotAllowed();
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
