<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The seizure threshold is configurable (SRS 3.1: "initial value 0.70, revisited
 * after model tuning"; SABY_SEIZURE_THRESHOLD). A CHECK hard-wired to >= 0.700
 * turned any lower threshold into a database error (HTTP 500) on ingest, so the
 * column only guards the valid probability range; the rule lives in SeizureDetector.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE seizure_events DROP CHECK seizure_events_confidence_chk');
        DB::statement('ALTER TABLE seizure_events ADD CONSTRAINT seizure_events_confidence_chk
            CHECK (confidence_score >= 0 AND confidence_score <= 1)');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE seizure_events DROP CHECK seizure_events_confidence_chk');
        DB::statement('ALTER TABLE seizure_events ADD CONSTRAINT seizure_events_confidence_chk
            CHECK (confidence_score >= 0.700 AND confidence_score <= 1.000)');
    }
};
