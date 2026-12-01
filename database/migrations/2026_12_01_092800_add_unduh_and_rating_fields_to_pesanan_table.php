<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table) {
                if (!Schema::hasColumn('pesanan', 'jumlah_unduh_final')) {
                    $table->unsignedInteger('jumlah_unduh_final')->default(0)->after('waktu_selesai');
                }
                if (!Schema::hasColumn('pesanan', 'terakhir_diunduh_at')) {
                    $table->timestamp('terakhir_diunduh_at')->nullable()->after('jumlah_unduh_final');
                }
                if (!Schema::hasColumn('pesanan', 'rating_desainer')) {
                    $table->unsignedTinyInteger('rating_desainer')->nullable()->after('terakhir_diunduh_at');
                }
                if (!Schema::hasColumn('pesanan', 'ulasan_desainer')) {
                    $table->text('ulasan_desainer')->nullable()->after('rating_desainer');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table) {
                foreach (['ulasan_desainer', 'rating_desainer', 'terakhir_diunduh_at', 'jumlah_unduh_final'] as $kolom) {
                    if (Schema::hasColumn('pesanan', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }
    }
};
