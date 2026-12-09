<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('transactions', 'courier_rating')) {
                    $table->unsignedTinyInteger('courier_rating')->nullable()->after('courier_vehicle');
                }
                if (!Schema::hasColumn('transactions', 'courier_review')) {
                    $table->text('courier_review')->nullable()->after('courier_rating');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('transactions', 'courier_rating')) {
                    $cols[] = 'courier_rating';
                }
                if (Schema::hasColumn('transactions', 'courier_review')) {
                    $cols[] = 'courier_review';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
