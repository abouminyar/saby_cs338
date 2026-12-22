<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FR-06 / FR-08: the stored classification is binary again (normal / abnormal).
 * The model's own verdict (noise / invalid) is only used by the optional episode
 * rule and kept in devices.recent_verdicts, never shown as the device's state.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('devices')->whereIn('last_label', ['noise', 'invalid'])->update(['last_label' => 'normal']);
        Schema::table('devices', function (Blueprint $table): void {
            $table->enum('last_label', ['normal', 'abnormal'])->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->enum('last_label', ['normal', 'abnormal', 'noise', 'invalid'])->nullable()->change();
        });
    }
};
