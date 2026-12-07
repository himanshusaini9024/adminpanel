<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            if (!Schema::hasColumn('returns', 'refund_method')) {
                $table->string('refund_method')->nullable()->after('refund_amount');
            }
            if (!Schema::hasColumn('returns', 'refund_notes')) {
                $table->text('refund_notes')->nullable()->after('refund_method');
            }
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            if (Schema::hasColumn('returns', 'refund_notes')) {
                $table->dropColumn('refund_notes');
            }
            if (Schema::hasColumn('returns', 'refund_method')) {
                $table->dropColumn('refund_method');
            }
        });
    }
};
