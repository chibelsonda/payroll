<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('paid_at');
            }
        });

        // Use a text column to simplify status extension on PostgreSQL.
        DB::statement("ALTER TABLE payments ALTER COLUMN status TYPE VARCHAR(20)");
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'cancelled_at')) {
                $table->dropColumn('cancelled_at');
            }
        });

        DB::statement("ALTER TABLE payments ALTER COLUMN status TYPE VARCHAR(10)");
    }
};
