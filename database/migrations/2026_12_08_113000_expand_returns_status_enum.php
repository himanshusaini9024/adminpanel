<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ensure all return workflow statuses exist on production ENUM.
     * Missing pickup_failed caused: Data truncated for column 'status'.
     */
    public function up(): void
    {
        if (!Schema::hasTable('returns')) {
            return;
        }

        DB::statement("ALTER TABLE `returns` MODIFY `status` ENUM(
            'pending',
            'approved',
            'rejected',
            'pickup_scheduled',
            'pickup_failed',
            'picked_up',
            'in_transit',
            'delivered',
            'refunded',
            'refundprocess',
            'replacement_shipped',
            'replacement_created'
        ) NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        // Keep expanded values — rolling back ENUM can break rows already using them.
    }
};
