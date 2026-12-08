<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add is_auto_corrected column
        Schema::table('attendance', function (Blueprint $table) {
            $table->boolean('is_auto_corrected')->default(false)->after('needs_review');
        });

        // Laravel's enum() creates VARCHAR in PostgreSQL, so use a check
        // constraint for the allowed status values.
        DB::statement("ALTER TABLE attendance DROP CONSTRAINT IF EXISTS attendance_status_check");
        DB::statement("ALTER TABLE attendance ADD CONSTRAINT attendance_status_check CHECK (status IN ('present', 'absent', 'leave', 'incomplete', 'needs_review'))");
        DB::statement("ALTER TABLE attendance ALTER COLUMN status SET DEFAULT 'present'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance', function (Blueprint $table) {
            $table->dropColumn('is_auto_corrected');
        });

        // Revert status constraint.
        DB::statement("ALTER TABLE attendance DROP CONSTRAINT IF EXISTS attendance_status_check");
        DB::statement("ALTER TABLE attendance ADD CONSTRAINT attendance_status_check CHECK (status IN ('present', 'absent', 'leave'))");
        DB::statement("ALTER TABLE attendance ALTER COLUMN status SET DEFAULT 'present'");
    }
};
