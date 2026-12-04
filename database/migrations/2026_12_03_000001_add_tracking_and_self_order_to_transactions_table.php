<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'is_sameday')) {
                $table->boolean('is_sameday')->default(false)->after('delivery_date');
            }
            if (!Schema::hasColumn('transactions', 'estimated_arrival')) {
                $table->string('estimated_arrival', 100)->nullable()->after('is_sameday');
            }
            if (!Schema::hasColumn('transactions', 'courier_name')) {
                $table->string('courier_name', 100)->nullable()->after('estimated_arrival');
            }
            if (!Schema::hasColumn('transactions', 'courier_phone')) {
                $table->string('courier_phone', 25)->nullable()->after('courier_name');
            }
            if (!Schema::hasColumn('transactions', 'courier_lat')) {
                $table->decimal('courier_lat', 10, 7)->nullable()->after('courier_phone');
            }
            if (!Schema::hasColumn('transactions', 'courier_lng')) {
                $table->decimal('courier_lng', 10, 7)->nullable()->after('courier_lat');
            }
            if (!Schema::hasColumn('transactions', 'destination_lat')) {
                $table->decimal('destination_lat', 10, 7)->nullable()->after('courier_lng');
            }
            if (!Schema::hasColumn('transactions', 'destination_lng')) {
                $table->decimal('destination_lng', 10, 7)->nullable()->after('destination_lat');
            }
            if (!Schema::hasColumn('transactions', 'courier_updated_at')) {
                $table->timestamp('courier_updated_at')->nullable()->after('destination_lng');
            }
        });
    }

    public function down(): void
    {
        $cols = array_values(array_filter([
            'is_sameday',
            'estimated_arrival',
            'courier_name',
            'courier_phone',
            'courier_lat',
            'courier_lng',
            'destination_lat',
            'destination_lng',
            'courier_updated_at',
        ], fn (string $col) => Schema::hasColumn('transactions', $col)));

        if (!empty($cols)) {
            Schema::table('transactions', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }
};
