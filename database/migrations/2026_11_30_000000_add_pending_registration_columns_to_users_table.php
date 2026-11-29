<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'pending_student_id')) {
                $table->foreignId('pending_student_id')->nullable()->after('last_login_at')
                    ->constrained('students')->nullOnDelete();
            }

            if (! Schema::hasColumn('users', 'pending_guardian_id')) {
                $table->foreignId('pending_guardian_id')->nullable()->after('pending_student_id')
                    ->constrained('guardians')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'pending_student_id')) {
                $table->dropConstrainedForeignId('pending_student_id');
            }

            if (Schema::hasColumn('users', 'pending_guardian_id')) {
                $table->dropConstrainedForeignId('pending_guardian_id');
            }
        });
    }
};
