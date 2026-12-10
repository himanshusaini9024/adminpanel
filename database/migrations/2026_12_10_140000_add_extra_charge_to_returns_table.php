<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            if (!Schema::hasColumn('returns', 'extra_charge')) {
                $table->decimal('extra_charge', 10, 2)->default(0)->after('refund_amount');
            }
            if (!Schema::hasColumn('returns', 'extra_charge_status')) {
                $table->string('extra_charge_status', 20)->default('none')->after('extra_charge');
            }
            if (!Schema::hasColumn('returns', 'extra_charge_reference')) {
                $table->string('extra_charge_reference', 120)->nullable()->after('extra_charge_status');
            }
            if (!Schema::hasColumn('returns', 'extra_charge_paid_at')) {
                $table->timestamp('extra_charge_paid_at')->nullable()->after('extra_charge_reference');
            }
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            foreach (['extra_charge_paid_at', 'extra_charge_reference', 'extra_charge_status', 'extra_charge'] as $col) {
                if (Schema::hasColumn('returns', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
