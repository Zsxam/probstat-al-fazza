<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'vehicle_type')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('vehicle_type', 20)->default('motor')->after('phone');
            });
        }

        if (!Schema::hasColumn('transactions', 'courier_vehicle')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('courier_vehicle', 20)->nullable()->after('courier_phone');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transactions', 'courier_vehicle')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('courier_vehicle');
            });
        }

        if (Schema::hasColumn('users', 'vehicle_type')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('vehicle_type');
            });
        }
    }
};

