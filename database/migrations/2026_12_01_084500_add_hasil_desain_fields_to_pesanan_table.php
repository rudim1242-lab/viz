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
                if (!Schema::hasColumn('pesanan', 'file_hasil_awal')) {
                    $table->string('file_hasil_awal', 255)->nullable()->after('alasan_batal');
                }
                if (!Schema::hasColumn('pesanan', 'catatan_hasil_awal')) {
                    $table->text('catatan_hasil_awal')->nullable()->after('file_hasil_awal');
                }
                if (!Schema::hasColumn('pesanan', 'file_hasil_final')) {
                    $table->text('file_hasil_final')->nullable()->after('catatan_hasil_awal');
                }
                if (!Schema::hasColumn('pesanan', 'catatan_hasil_final')) {
                    $table->text('catatan_hasil_final')->nullable()->after('file_hasil_final');
                }
                if (!Schema::hasColumn('pesanan', 'catatan_revisi')) {
                    $table->text('catatan_revisi')->nullable()->after('catatan_hasil_final');
                }
                if (!Schema::hasColumn('pesanan', 'persetujuan_klien')) {
                    $table->boolean('persetujuan_klien')->default(false)->after('catatan_revisi');
                }
                if (!Schema::hasColumn('pesanan', 'waktu_selesai')) {
                    $table->timestamp('waktu_selesai')->nullable()->after('persetujuan_klien');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table) {
                $kolom = [
                    'waktu_selesai',
                    'persetujuan_klien',
                    'catatan_revisi',
                    'catatan_hasil_final',
                    'file_hasil_final',
                    'catatan_hasil_awal',
                    'file_hasil_awal',
                ];
                foreach ($kolom as $k) {
                    if (Schema::hasColumn('pesanan', $k)) {
                        $table->dropColumn($k);
                    }
                }
            });
        }
    }
};
