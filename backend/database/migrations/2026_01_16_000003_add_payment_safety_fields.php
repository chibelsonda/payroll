<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('idempotency_key')->nullable()->after('metadata');
            $table->timestamp('refunded_at')->nullable()->after('cancelled_at');
            $table->string('refund_provider_reference_id')->nullable()->after('refunded_at');
            $table->decimal('refund_amount', 10, 2)->nullable()->after('refund_provider_reference_id');
            $table->string('refund_reason')->nullable()->after('refund_amount');
            $table->unique(['company_id', 'idempotency_key'], 'payments_company_idempotency_unique');
        });

        DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_status_check');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending','paid','cancelled','failed','expired','refunded'))");
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique('payments_company_idempotency_unique');
            $table->dropColumn([
                'idempotency_key',
                'refunded_at',
                'refund_provider_reference_id',
                'refund_amount',
                'refund_reason',
            ]);
        });
    }
};
