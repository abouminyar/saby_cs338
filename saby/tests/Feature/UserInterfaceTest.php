<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Devices\RegisterDeviceAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** NFR-12 (TC-54), C2, FR-08/09/10 copy, and the de-duplicated layout. */
final class UserInterfaceTest extends TestCase
{
    use RefreshDatabase;

    private const DISCLAIMER = 'أداة مساندة وليس تشخيصًا طبيًا';

    private function parentWithDevice(): User
    {
        $parent = User::factory()->create();
        $child = $parent->children()->create(['name' => 'آدم', 'birth_date' => now()->subMonths(7)->toDateString()]);
        app(RegisterDeviceAction::class)->execute('DEV-1001')['device']->forceFill(['child_id' => $child->id])->save();

        return $parent;
    }

    public function test_tc54_disclaimer_is_on_every_parent_page_exactly_once(): void
    {
        $parent = $this->parentWithDevice();

        foreach (['/dashboard', '/seizures', '/device'] as $url) {
            $html = $this->actingAs($parent)->get($url)->assertOk()->assertSee(self::DISCLAIMER)->getContent();
            $this->assertSame(1, mb_substr_count($html, self::DISCLAIMER), $url);
            $this->assertStringNotContainsString('وليست تشخيصًا', $html, $url);
        }
    }

    public function test_disclaimer_appears_before_the_page_content_on_the_dashboard(): void
    {
        $html = $this->actingAs($this->parentWithDevice())->get('/dashboard')->getContent();

        $this->assertLessThan(mb_strpos($html, 'الحالة المباشرة'), mb_strpos($html, self::DISCLAIMER));
    }

    public function test_guest_pages_carry_the_disclaimer(): void
    {
        $this->get('/login')->assertOk()->assertSee(self::DISCLAIMER);
        $this->get('/register')->assertOk()->assertSee(self::DISCLAIMER);
    }

    public function test_c2_no_third_party_requests_from_pages(): void
    {
        $pages = [$this->get('/login')->getContent(), $this->actingAs($this->parentWithDevice())->get('/dashboard')->getContent()];

        $ownHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        foreach ($pages as $html) {
            $this->assertStringNotContainsString('fonts.googleapis.com', $html);
            $this->assertStringNotContainsString('fonts.gstatic.com', $html);
            preg_match_all('#<(?:script|link)[^>]*(?:src|href)="(https?://[^"]+)"#', $html, $m);
            foreach ($m[1] as $url) {
                $this->assertSame($ownHost, parse_url($url, PHP_URL_HOST), $url);
            }
        }
    }

    public function test_script_urls_come_from_the_server(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('<meta name="saby-login-url" content="'.route('login').'">', false);
    }

    public function test_dashboard_copy_matches_the_specification(): void
    {
        $this->actingAs($this->parentWithDevice())->get('/dashboard')->assertOk()
            ->assertSee('تنبيه: تم اكتشاف نوبة تنفسية محتملة')
            ->assertSee('إيقاف الرنين')
            ->assertSee('تفعيل التنبيهات')
            ->assertSee('إيقاف التنبيهات')
            ->assertSee('غير مفعّلة')
            ->assertSee('مفعّلة')
            ->assertSee('لا توجد نوبات مسجلة')
            ->assertSee('متصل بالخادم');
    }

    public function test_no_blade_syntax_leaks_into_any_page(): void
    {
        $parent = $this->parentWithDevice();
        $admin = User::factory()->admin()->create();
        $pages = ['/dashboard' => $parent, '/seizures' => $parent, '/device' => $parent, '/admin' => $admin, '/admin/users' => $admin, '/admin/devices' => $admin];

        foreach ($pages as $url => $user) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();
            foreach (['{{--', '--}}', '{{ $', '@if', '@foreach', '@endif'] as $token) {
                $this->assertStringNotContainsString($token, $html, "{$url} leaks {$token}");
            }
        }
    }

        public function test_dashboard_has_a_single_live_status_section(): void
    {
        $html = $this->actingAs($this->parentWithDevice())->get('/dashboard')->getContent();

        $this->assertSame(1, mb_substr_count($html, '>الحالة المباشرة<'));
    }

    public function test_sidebar_has_no_duplicate_links_or_dead_alert_toggle(): void
    {
        $html = $this->actingAs($this->parentWithDevice())->get('/seizures')->getContent();
        $sidebars = substr_count($html, 'data-sidebar="sidebar"'); // desktop + mobile sheet

        $this->assertSame(2, $sidebars);
        $this->assertSame($sidebars, substr_count($html, 'href="'.route('parent.device').'"'), 'one link per sidebar copy');
        $this->assertStringNotContainsString('$store.alerts && $store.alerts.toggle()', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
    }

    public function test_page_titles_are_not_repeated(): void
    {
        $seizures = $this->actingAs($this->parentWithDevice())->get('/seizures')->getContent();
        $this->assertStringContainsString('<h1 class="text-base font-medium">سجل النوبات</h1>', $seizures);
        $this->assertDoesNotMatchRegularExpression('#<h2[^>]*>سجل النوبات</h2>#u', $seizures);

        $users = $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->getContent();
        $this->assertStringContainsString('<h1 class="text-base font-medium">المستخدمون والأطفال</h1>', $users);
        $this->assertDoesNotMatchRegularExpression('#<h2[^>]*>المستخدمون والأطفال</h2>#u', $users);
        $this->assertStringNotContainsString('<x-ui.icon name="baby" /> عرض الأطفال', $users);
    }

    public function test_login_error_is_shown_once_and_linked_to_the_field(): void
    {
        User::factory()->create(['email' => 'salma@example.com', 'password' => 'password']);

        $this->post('/login', ['email' => 'salma@example.com', 'password' => 'wrong-pass']);
        $html = $this->get('/login')->getContent();

        $this->assertSame(1, mb_substr_count($html, 'البريد الإلكتروني أو كلمة المرور غير صحيحة.'));
        $this->assertStringContainsString('aria-describedby="email-error"', $html);
        $this->assertStringContainsString('id="email-error"', $html);
    }

    public function test_register_error_is_shown_once_under_the_field(): void
    {
        User::factory()->create(['email' => 'p8@example.com']);

        $this->post('/register', ['name' => 'x', 'email' => 'p8@example.com', 'password' => 'pass1234', 'child_name' => 'y', 'child_birth_date' => now()->toDateString()]);
        $html = $this->get('/register')->getContent();

        $this->assertSame(1, mb_substr_count($html, 'هذا البريد مسجّل مسبقًا. استخدم بريدًا آخر.'));
    }

    public function test_device_mockup_polls_within_five_seconds_and_names_the_bridge_service(): void
    {
        $html = $this->actingAs($this->parentWithDevice())->get('/device')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/interval: (\d+)/', $html);
        preg_match_all('/interval: (\d+)/', $html, $m);
        foreach ($m[1] as $ms) {
            $this->assertLessThanOrEqual(5000, (int) $ms);
        }
        $this->assertStringContainsString('يجب أن تكون الشبكة بتردد 2.4 GHz', $html);
    }

    public function test_alerts_stay_in_the_page_without_os_notifications(): void
    {
        // FR-10 asks for a visual alert and a ring inside the open page only.
        $this->actingAs($this->parentWithDevice())->get('/dashboard')->assertOk()
            ->assertSee('تفعيل التنبيهات')
            ->assertDontSee('إشعار على الجهاز')
            ->assertDontSee('السماح بالإشعارات')
            ->assertDontSee('saby-sw-url', false);
        $this->assertFileDoesNotExist(public_path('sw.js'));
    }

    public function test_fr10_alert_banner_stays_in_view_while_scrolling(): void
    {
        $view = (string) file_get_contents(resource_path('views/parent/dashboard.blade.php'));

        $this->assertMatchesRegularExpression('/class="sticky top-2 [^"]*"[^>]*x-show="alarmVisible"/', $view);
    }

    public function test_nfr09_web_requests_do_not_share_env_values_through_putenv(): void
    {
        $index = (string) file_get_contents(public_path('index.php'));

        $this->assertNotFalse($disabled = strpos($index, 'Env::disablePutenv();'));
        $this->assertLessThan(strpos($index, '/../bootstrap/app.php'), $disabled);
    }

    public function test_framework_file_serving_routes_are_closed(): void
    {
        $this->get('/storage/anything.txt')->assertNotFound();
        $this->put('/storage/anything.txt', ['x' => 1])->assertNotFound();
    }

    public function test_login_has_no_remember_me_option(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('name="remember"', false)->assertDontSee('تذكّرني');
    }
}
