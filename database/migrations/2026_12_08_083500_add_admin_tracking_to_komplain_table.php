<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('komplain')) {
            Schema::table('komplain', function (Blueprint $table) {
                if (!Schema::hasColumn('komplain', 'id_admin')) {
                    $table->foreignId('id_admin')
                        ->nullable()
                        ->after('id_desainer_pengganti')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('komplain', 'waktu_ditanggapi')) {
                    $table->timestamp('waktu_ditanggapi')->nullable()->after('id_admin');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('komplain')) {
            Schema::table('komplain', function (Blueprint $table) {
                if (Schema::hasColumn('komplain', 'waktu_ditanggapi')) {
                    $table->dropColumn('waktu_ditanggapi');
                }
                if (Schema::hasColumn('komplain', 'id_admin')) {
                    $table->dropConstrainedForeignId('id_admin');
                }
            });
        }
    }
};
