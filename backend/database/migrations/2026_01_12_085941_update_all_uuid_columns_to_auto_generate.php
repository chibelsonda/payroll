<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // List of all tables with UUID columns
        $tables = [
            'users',
            'companies',
            'departments',
            'positions',
            'employees', // renamed from students
            'payroll_runs',
            'payrolls',
            'payroll_earnings',
            'payroll_deductions',
            'salaries',
            'deductions',
            'taxes',
            'contributions',
            'loans',
            'leave_requests',
            'leaves',
            'attendance',
            'attendance_logs',
            'payslips',
            'salary_payments',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'uuid')) {
                // Fill existing gaps, then enforce generated UUIDs for future rows.
                DB::statement("UPDATE {$table} SET uuid = gen_random_uuid() WHERE uuid IS NULL");
                DB::statement("ALTER TABLE {$table} ALTER COLUMN uuid SET DEFAULT gen_random_uuid()");
                DB::statement("ALTER TABLE {$table} ALTER COLUMN uuid SET NOT NULL");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'users',
            'companies',
            'departments',
            'positions',
            'employees',
            'payroll_runs',
            'payrolls',
            'payroll_earnings',
            'payroll_deductions',
            'salaries',
            'deductions',
            'taxes',
            'contributions',
            'loans',
            'leave_requests',
            'leaves',
            'attendance',
            'attendance_logs',
            'payslips',
            'salary_payments',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'uuid')) {
                DB::statement("ALTER TABLE {$table} ALTER COLUMN uuid DROP DEFAULT");
                DB::statement("ALTER TABLE {$table} ALTER COLUMN uuid DROP NOT NULL");
            }
        }
    }
};
