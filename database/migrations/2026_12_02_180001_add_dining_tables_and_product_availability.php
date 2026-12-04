<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'is_available')) {
                $table->boolean('is_available')->default(true)->after('stok');
            }
        });

        if (!Schema::hasTable('dining_tables')) {
            Schema::create('dining_tables', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_meja', 50)->unique();
                $table->string('slug', 60)->unique();
                $table->unsignedInteger('kapasitas')->default(4);
                $table->string('lokasi', 100)->nullable();
                $table->string('status', 30)->default('tersedia'); // tersedia, terisi, nonaktif
                $table->string('catatan', 255)->nullable();
                $table->timestamps();
            });

            // Pastikan Meja-01 bawaan tersedia secara default
            DB::table('dining_tables')->insert([
                'nomor_meja' => 'Meja-01',
                'slug' => 'meja-01',
                'kapasitas' => 4,
                'lokasi' => 'Area Utama',
                'status' => 'tersedia',
                'catatan' => 'Meja utama QR Self-Ordering',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dining_tables');

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'is_available')) {
                $table->dropColumn('is_available');
            }
        });
    }
};
