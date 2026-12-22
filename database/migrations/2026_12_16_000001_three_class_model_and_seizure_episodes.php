<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The cnn14_saby3 model has three classes (normal / abnormal / noise) and the
 * bridge reports clips rejected by the quality gate as "invalid". A seizure is
 * now an episode (2 of the last 3 clips abnormal), so each device keeps its
 * last verdicts and the time of the last abnormal clip of the open episode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->enum('last_label', ['normal', 'abnormal', 'noise', 'invalid'])->nullable()->change();
            $table->json('recent_verdicts')->nullable()->after('last_classified_at');
            $table->timestamp('episode_last_abnormal_at')->nullable()->after('recent_verdicts');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->dropColumn(['recent_verdicts', 'episode_last_abnormal_at']);
        });
        DB::table('devices')->whereIn('last_label', ['noise', 'invalid'])->update(['last_label' => null]);
        Schema::table('devices', function (Blueprint $table): void {
            $table->enum('last_label', ['normal', 'abnormal'])->nullable()->change();
        });
    }
};
