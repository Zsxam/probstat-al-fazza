<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Ubah enum('admin','kasir') menjadi string agar mendukung role 'kurir' di MySQL & SQLite
            $table->string('role', 30)->default('kasir')->change();

            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 25)->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('phone');
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'courier_id')) {
                $table->foreignId('courier_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('transactions', 'shipping_method')) {
                $table->string('shipping_method', 30)->default('kurir_toko')->after('delivery_date');
            }
            if (!Schema::hasColumn('transactions', 'shipping_cost')) {
                $table->integer('shipping_cost')->default(0)->after('shipping_method');
            }
            if (!Schema::hasColumn('transactions', 'shipping_distance_km')) {
                $table->decimal('shipping_distance_km', 8, 2)->nullable()->after('shipping_cost');
            }
            if (!Schema::hasColumn('transactions', 'expedition_service')) {
                $table->string('expedition_service', 60)->nullable()->after('shipping_distance_km');
            }
            if (!Schema::hasColumn('transactions', 'tracking_number')) {
                $table->string('tracking_number', 100)->nullable()->after('expedition_service');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'courier_id')) {
                $table->dropConstrainedForeignId('courier_id');
            }
            $cols = array_values(array_filter([
                'shipping_method',
                'shipping_cost',
                'shipping_distance_km',
                'expedition_service',
                'tracking_number',
            ], fn (string $c) => Schema::hasColumn('transactions', $c)));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $cols = array_values(array_filter(['phone', 'is_active'], fn (string $c) => Schema::hasColumn('users', $c)));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

