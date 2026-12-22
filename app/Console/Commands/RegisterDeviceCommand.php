<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Devices\RegisterDeviceAction;
use Illuminate\Console\Command;

final class RegisterDeviceCommand extends Command
{
    protected $signature = 'saby:device {code : Device code, e.g. SABY-8C82B6} {--key= : Use this key instead of generating one}';

    protected $description = 'Pre-register a sensor unit and print its identity key (shown once).';

    public function handle(RegisterDeviceAction $register): int
    {
        $code = strtoupper((string) $this->argument('code'));
        $result = $register->execute($code, $this->option('key') ? (string) $this->option('key') : null);

        $this->components->info("Device {$code} registered.");
        $this->line("  SABY_DEVICE_CODE={$code}");
        $this->line("  SABY_DEVICE_KEY={$result['key']}");
        $this->components->warn('Store the key now: only its SHA-256 hash is kept in the database.');

        return self::SUCCESS;
    }
}
