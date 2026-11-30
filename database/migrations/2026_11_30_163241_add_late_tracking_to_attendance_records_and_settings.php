<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            // Check-in timing against the configured cutoff (plus the optional
            // grace period stored in settings.late_threshold_minutes).
            $table->boolean('is_late')->default(false)->after('attendance_date')->index();
            $table->unsignedSmallInteger('late_minutes')->nullable()->after('is_late');

            // Check-out timing against the configured check-out window.
            $table->boolean('early_out')->default(false)->after('late_minutes');
            $table->boolean('after_cutoff')->default(false)->after('early_out');
        });

        Schema::table('settings', function (Blueprint $table) {
            // How many late check-ins a student may collect before the system
            // flags them.
            $table->unsignedSmallInteger('late_flag_threshold')->default(3)->after('late_threshold_minutes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropIndex(['is_late']);
            $table->dropColumn(['is_late', 'late_minutes', 'early_out', 'after_cutoff']);
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('late_flag_threshold');
        });
    }
};
