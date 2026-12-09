<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dining_tables')) {
            Schema::table('dining_tables', function (Blueprint $table) {
                if (!Schema::hasColumn('dining_tables', 'tipe_pesanan')) {
                    $table->string('tipe_pesanan', 20)->default('qr')->after('status'); // qr | non_qr
                }
            });

            // Hapus label bawaan "Meja utama QR Self-Ordering"
            DB::table('dining_tables')
                ->where('catatan', 'Meja utama QR Self-Ordering')
                ->update(['catatan' => null]);

            // Pastikan Meja-03 terdaftar
            $hasMeja03 = DB::table('dining_tables')
                ->where('slug', 'meja-03')
                ->orWhere('nomor_meja', 'Meja-03')
                ->exists();

            if (!$hasMeja03) {
                DB::table('dining_tables')->insert([
                    'nomor_meja' => 'Meja-03',
                    'slug' => 'meja-03',
                    'kapasitas' => 4,
                    'lokasi' => 'Area Utama',
                    'status' => 'tersedia',
                    'tipe_pesanan' => 'qr',
                    'catatan' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dining_tables') && Schema::hasColumn('dining_tables', 'tipe_pesanan')) {
            Schema::table('dining_tables', function (Blueprint $table) {
                $table->dropColumn('tipe_pesanan');
            });
        }
    }
};
