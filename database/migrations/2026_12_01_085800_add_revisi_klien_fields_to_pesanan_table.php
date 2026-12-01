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
                if (!Schema::hasColumn('pesanan', 'revisi_terpakai')) {
                    $table->unsignedTinyInteger('revisi_terpakai')->default(0)->after('kuota_revisi');
                }
                if (!Schema::hasColumn('pesanan', 'file_lampiran_revisi')) {
                    $table->string('file_lampiran_revisi', 255)->nullable()->after('catatan_revisi');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table) {
                if (Schema::hasColumn('pesanan', 'file_lampiran_revisi')) {
                    $table->dropColumn('file_lampiran_revisi');
                }
                if (Schema::hasColumn('pesanan', 'revisi_terpakai')) {
                    $table->dropColumn('revisi_terpakai');
                }
            });
        }
    }
};
