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
                if (!Schema::hasColumn('pesanan', 'catatan_admin')) {
                    $table->text('catatan_admin')->nullable()->after('status_pengerjaan');
                }
                if (!Schema::hasColumn('pesanan', 'alasan_batal')) {
                    $table->text('alasan_batal')->nullable()->after('catatan_admin');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table) {
                if (Schema::hasColumn('pesanan', 'alasan_batal')) {
                    $table->dropColumn('alasan_batal');
                }
                if (Schema::hasColumn('pesanan', 'catatan_admin')) {
                    $table->dropColumn('catatan_admin');
                }
            });
        }
    }
};
