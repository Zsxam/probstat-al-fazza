<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('table_number', 50)->nullable()->after('customer_name');
            $table->string('order_type', 50)->change();
            $table->string('payment_status', 50)->default('pending')->change();
            $table->string('order_status', 50)->default('baru')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('table_number');
        });
    }
};
