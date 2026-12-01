<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pembayaran') && !Schema::hasColumn('pembayaran', 'snap_token')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->string('snap_token', 255)->nullable()->after('penyedia_pembayaran');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pembayaran') && Schema::hasColumn('pembayaran', 'snap_token')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->dropColumn('snap_token');
            });
        }
    }
};
