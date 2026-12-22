<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table): void {
            $table->id();
            $table->string('device_code', 32)->unique();
            $table->char('device_key_hash', 64);
            $table->foreignId('child_id')->nullable()->unique()
                ->constrained('children')->nullOnDelete();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->enum('last_label', ['normal', 'abnormal'])->nullable();
            $table->decimal('last_confidence', 4, 3)->nullable();
            $table->timestamp('last_classified_at')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE devices ADD CONSTRAINT devices_last_confidence_chk
                CHECK (last_confidence IS NULL OR last_confidence BETWEEN 0 AND 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
