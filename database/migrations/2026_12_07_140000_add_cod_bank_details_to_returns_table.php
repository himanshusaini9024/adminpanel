<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            if (!Schema::hasColumn('returns', 'refund_account_name')) {
                $table->string('refund_account_name')->nullable()->after('refund_notes');
            }
            if (!Schema::hasColumn('returns', 'refund_bank_name')) {
                $table->string('refund_bank_name')->nullable()->after('refund_account_name');
            }
            if (!Schema::hasColumn('returns', 'refund_account_number')) {
                $table->string('refund_account_number')->nullable()->after('refund_bank_name');
            }
            if (!Schema::hasColumn('returns', 'refund_ifsc')) {
                $table->string('refund_ifsc', 20)->nullable()->after('refund_account_number');
            }
            if (!Schema::hasColumn('returns', 'refund_upi')) {
                $table->string('refund_upi')->nullable()->after('refund_ifsc');
            }
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            foreach ([
                'refund_upi',
                'refund_ifsc',
                'refund_account_number',
                'refund_bank_name',
                'refund_account_name',
            ] as $column) {
                if (Schema::hasColumn('returns', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
