<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * A-06: the admin account is created by the team, never self-registered.
 * No password is hard-coded: ADMIN_PASSWORD is used when set, otherwise a
 * random one is generated and printed once.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('saby.admin.email');
        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        $configured = (string) config('saby.admin.password');
        $password = $configured !== '' ? $configured : Str::password(16);

        User::query()->create([
            'name' => 'مدير النظام',
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);

        if ($configured === '') {
            $this->command?->warn("{$email}  password: {$password}  (غيّرها أو اضبط ADMIN_PASSWORD)");
        }
    }
}
