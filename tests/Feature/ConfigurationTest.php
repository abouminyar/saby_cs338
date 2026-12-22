<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Configuration guards (FR-08 poll <= 5 s, seizure episode rule) and the admin seeder (A-06). */
final class ConfigurationTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, string> $env */
    private function sabyConfig(array $env): array
    {
        foreach ($env as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }

        try {
            return require config_path('saby.php');
        } finally {
            foreach (array_keys($env) as $key) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            }
        }
    }

    public function test_defaults_follow_the_srs(): void
    {
        $config = $this->sabyConfig([]);

        $this->assertSame('threshold', $config['seizure_rule']);
        $this->assertSame(0.70, $config['seizure_threshold']);
        $this->assertSame(['start_abnormal' => 2, 'start_window' => 3, 'end_after_seconds' => 60, 'history_seconds' => 90], $config['episode']);
        $this->assertSame(120, $config['offline_after_seconds']);
        $this->assertSame(3000, $config['poll_interval_ms']);
    }

    public function test_poll_interval_never_exceeds_five_seconds(): void
    {
        $this->assertSame(5000, $this->sabyConfig(['SABY_POLL_MS' => '9000'])['poll_interval_ms']);
        $this->assertSame(1000, $this->sabyConfig(['SABY_POLL_MS' => '10'])['poll_interval_ms']);
    }

    public function test_threshold_stays_a_probability_and_the_rule_is_one_of_two(): void
    {
        $this->assertSame(1.0, $this->sabyConfig(['SABY_SEIZURE_THRESHOLD' => '7'])['seizure_threshold']);
        $this->assertSame(0.0, $this->sabyConfig(['SABY_SEIZURE_THRESHOLD' => '-1'])['seizure_threshold']);
        $this->assertSame('episode', $this->sabyConfig(['SABY_SEIZURE_RULE' => 'episode'])['seizure_rule']);
        $this->assertSame('threshold', $this->sabyConfig(['SABY_SEIZURE_RULE' => 'other'])['seizure_rule']);
    }

    public function test_episode_rule_is_configurable_and_stays_positive(): void
    {
        $this->assertSame(3, $this->sabyConfig(['SABY_EPISODE_START_ABNORMAL' => '3'])['episode']['start_abnormal']);
        $this->assertSame(1, $this->sabyConfig(['SABY_EPISODE_START_WINDOW' => '0'])['episode']['start_window']);
        $this->assertSame(1, $this->sabyConfig(['SABY_EPISODE_END_AFTER' => '-5'])['episode']['end_after_seconds']);
    }

    public function test_admin_seeder_uses_the_configured_password(): void
    {
        config(['saby.admin' => ['email' => 'admin@saby.test', 'password' => 'Configured#2026']]);

        $this->seed(AdminSeeder::class);

        $admin = User::query()->where('email', 'admin@saby.test')->sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('Configured#2026', $admin->password));
    }

    public function test_admin_seeder_never_falls_back_to_a_known_password(): void
    {
        config(['saby.admin' => ['email' => 'admin@saby.test', 'password' => '']]);

        $this->seed(AdminSeeder::class);

        $admin = User::query()->where('email', 'admin@saby.test')->sole();
        $this->assertFalse(Hash::check('ChangeMe#2026', $admin->password));
        $this->assertFalse(Hash::check('', $admin->password));
    }

    public function test_admin_seeder_does_not_overwrite_an_existing_admin(): void
    {
        config(['saby.admin' => ['email' => 'admin@saby.test', 'password' => 'Second#2026']]);
        User::factory()->admin()->create(['email' => 'admin@saby.test', 'password' => 'First#2026']);

        $this->seed(AdminSeeder::class);

        $this->assertTrue(Hash::check('First#2026', User::query()->where('email', 'admin@saby.test')->value('password')));
    }
}
