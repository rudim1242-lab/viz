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
                if (!Schema::hasColumn('pesanan', 'file_hasil_revisi')) {
                    $table->string('file_hasil_revisi', 255)->nullable()->after('file_hasil_awal');
                }
                if (!Schema::hasColumn('pesanan', 'catatan_hasil_revisi')) {
                    $table->text('catatan_hasil_revisi')->nullable()->after('file_hasil_revisi');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table) {
                if (Schema::hasColumn('pesanan', 'catatan_hasil_revisi')) {
                    $table->dropColumn('catatan_hasil_revisi');
                }
                if (Schema::hasColumn('pesanan', 'file_hasil_revisi')) {
                    $table->dropColumn('file_hasil_revisi');
                }
            });
        }
    }
};
