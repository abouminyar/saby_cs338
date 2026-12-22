<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Device;
use App\Services\Devices\DeviceConnectivityService;
use Carbon\CarbonImmutable;
use Illuminate\Config\Repository;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** FR-13 / TC-36: online while the last clip is at most 120 s old (boots the app for the date cast). */
final class DeviceConnectivityServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** @return array<string, array{?int, bool}> */
    public static function ages(): array
    {
        return [
            'TC-36 118 s ago is online' => [118, true],
            'exactly 120 s ago is still online' => [120, true],
            'TC-36 122 s ago is offline' => [122, false],
            'just now is online' => [0, true],
            'never seen is offline' => [null, false],
        ];
    }

    #[DataProvider('ages')]
    public function test_online_window(?int $secondsAgo, bool $online): void
    {
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        CarbonImmutable::setTestNow($now);
        Carbon::setTestNow($now);

        $device = new Device;
        $device->last_seen_at = $secondsAgo === null ? null : $now->subSeconds($secondsAgo);
        $service = new DeviceConnectivityService(new Repository(['saby' => ['offline_after_seconds' => 120]]));

        $this->assertSame($online, $service->isOnline($device));
    }
}
