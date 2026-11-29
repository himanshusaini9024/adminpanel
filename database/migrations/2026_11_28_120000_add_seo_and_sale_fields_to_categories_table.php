<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'meta_title')) {
                $table->string('meta_title', 255)->nullable()->after('summary');
            }
            if (!Schema::hasColumn('categories', 'meta_description')) {
                $table->string('meta_description', 500)->nullable()->after('meta_title');
            }
            if (!Schema::hasColumn('categories', 'h1')) {
                $table->string('h1', 255)->nullable()->after('meta_description');
            }
            if (!Schema::hasColumn('categories', 'h2')) {
                $table->string('h2', 255)->nullable()->after('h1');
            }
            if (!Schema::hasColumn('categories', 'sell_at_mrp')) {
                $table->boolean('sell_at_mrp')->default(false)->after('status');
            }
            if (!Schema::hasColumn('categories', 'show_in_menu')) {
                $table->boolean('show_in_menu')->default(true)->after('sell_at_mrp');
            }
        });
    }

    public function down()
    {
        Schema::table('categories', function (Blueprint $table) {
            $cols = [
                'meta_title',
                'meta_description',
                'h1',
                'h2',
                'sell_at_mrp',
                'show_in_menu',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('categories', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
