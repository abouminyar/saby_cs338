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
        Schema::create('seizure_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()
                ->constrained('devices')->nullOnDelete();
            $table->timestamp('detected_at');
            $table->decimal('confidence_score', 4, 3);
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['child_id', 'detected_at'], 'seizure_events_child_detected_index');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE seizure_events ADD CONSTRAINT seizure_events_confidence_chk
                CHECK (confidence_score >= 0.700 AND confidence_score <= 1.000)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seizure_events');
    }
};
