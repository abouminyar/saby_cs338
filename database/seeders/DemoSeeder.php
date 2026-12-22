<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ClassificationLabel;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Device;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/** Local demo data mirroring the UI mock-ups (parent "سلمى", child "آدم"). */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('DEMO_PASSWORD', 'password');
        $now = CarbonImmutable::now();

        $salma = User::query()->firstOrCreate(['email' => 'salma@example.com'], [
            'name' => 'سلمى', 'password' => $password, 'role' => UserRole::Parent, 'status' => UserStatus::Active,
        ]);
        $adam = $salma->children()->firstOrCreate(['name' => 'آدم'], ['birth_date' => $now->subMonths(7)->toDateString()]);

        $device = Device::query()->where('device_code', (string) config('saby.device.code'))->first();
        if ($device !== null && $device->child_id === null) {
            $device->forceFill([
                'child_id' => $adam->id,
                'last_label' => ClassificationLabel::Normal,
                'last_confidence' => 0.88,
                'last_classified_at' => $now->subMinutes(3),
            ])->save();
        }

        if ($adam->seizureEvents()->doesntExist()) {
            $history = [
                [10, '02:41', 0.91, 'تمت مراجعة الطفل وكان نائمًا بشكل مريح'],
                [12, '23:07', 0.84, null],
                [18, '06:15', 0.77, null],
                [25, '21:52', 0.88, 'بعد الرضاعة مباشرة'],
                [32, '01:30', 0.73, null],
                [47, '04:05', 0.81, null],
                [63, '22:40', 0.79, null],
            ];

            foreach ($history as [$daysAgo, $time, $confidence, $note]) {
                [$hour, $minute] = array_map('intval', explode(':', $time));
                $adam->seizureEvents()->create([
                    'device_id' => $device?->id,
                    'detected_at' => $now->subDays($daysAgo)->setTime($hour, $minute),
                    'confidence_score' => $confidence,
                    'note' => $note,
                ]);
            }
        }

        $mona = User::query()->firstOrCreate(['email' => 'mona@example.com'], [
            'name' => 'منى الطاهر', 'password' => $password, 'role' => UserRole::Parent, 'status' => UserStatus::Active,
        ]);
        $layan = $mona->children()->firstOrCreate(['name' => 'ليان'], ['birth_date' => $now->subMonths(4)->toDateString()]);
        $dev2 = Device::query()->where('device_code', 'DEV-1001')->first();
        if ($dev2 !== null && $dev2->child_id === null) {
            $dev2->forceFill(['child_id' => $layan->id, 'last_seen_at' => $now->subHours(5)])->save();
            if ($layan->seizureEvents()->doesntExist()) {
                foreach ([3, 9, 21] as $i => $daysAgo) {
                    $layan->seizureEvents()->create([
                        'device_id' => $dev2->id,
                        'detected_at' => $now->subDays($daysAgo)->setTime(3 + $i, 20),
                        'confidence_score' => 0.72 + $i * 0.07,
                    ]);
                }
            }
        }

        User::query()->firstOrCreate(['email' => 'khaled@example.com'], [
            'name' => 'خالد المبروك', 'password' => $password, 'role' => UserRole::Parent, 'status' => UserStatus::Suspended,
        ])->children()->firstOrCreate(['name' => 'يوسف'], ['birth_date' => $now->subMonths(11)->toDateString()]);
    }
}
