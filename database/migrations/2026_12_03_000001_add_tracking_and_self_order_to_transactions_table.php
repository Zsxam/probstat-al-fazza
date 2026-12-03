<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Ubah order_type menjadi string agar mendukung 'self-order' di MySQL maupun SQLite
            $table->string('order_type', 30)->change();

            // Kolom Self-Order (Kiosk / QR Mandiri)
            $table->string('queue_number', 20)->nullable()->after('order_type');
            $table->string('dining_option', 20)->nullable()->after('queue_number'); // dine-in, take-away, delivery, pickup
            $table->string('table_number', 20)->nullable()->after('dining_option');

            // Kolom Tracking & Same-Day Live Map
            $table->boolean('is_sameday')->default(false)->after('delivery_date');
            $table->string('estimated_arrival', 100)->nullable()->after('is_sameday');
            $table->string('courier_name', 100)->nullable()->after('estimated_arrival');
            $table->string('courier_phone', 25)->nullable()->after('courier_name');
            $table->decimal('courier_lat', 10, 7)->nullable()->after('courier_phone');
            $table->decimal('courier_lng', 10, 7)->nullable()->after('courier_lat');
            $table->decimal('destination_lat', 10, 7)->nullable()->after('courier_lng');
            $table->decimal('destination_lng', 10, 7)->nullable()->after('destination_lat');
            $table->timestamp('courier_updated_at')->nullable()->after('destination_lng');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'queue_number',
                'dining_option',
                'table_number',
                'is_sameday',
                'estimated_arrival',
                'courier_name',
                'courier_phone',
                'courier_lat',
                'courier_lng',
                'destination_lat',
                'destination_lng',
                'courier_updated_at',
            ]);
        });
    }
};

