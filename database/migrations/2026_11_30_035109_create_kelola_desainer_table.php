<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kelola_desainer', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable()->index();
            $table->string('nama', 100);
            $table->string('no_whatsapp', 25)->nullable();
            $table->string('email', 120);
            $table->string('tipe_desainer', 30)->default('Freelance'); // Internal / Freelance
            $table->string('spesialisasi', 100)->nullable();
            $table->unsignedTinyInteger('komisi_persen')->default(75);
            $table->unsignedInteger('pesanan_aktif')->default(0);
            $table->string('status_ketersediaan', 30)->default('Tersedia'); // Tersedia / Sibuk
            $table->string('status_akun', 30)->default('Aktif'); // Aktif / Nonaktif
            $table->text('alasan_nonaktif')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelola_desainer');
    }
};
