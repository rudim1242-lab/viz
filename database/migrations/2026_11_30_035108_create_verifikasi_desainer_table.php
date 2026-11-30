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
        Schema::create('verifikasi_desainer', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable()->index();
            $table->string('nama', 100);
            $table->string('no_whatsapp', 25);
            $table->string('email', 120);
            $table->string('spesialisasi', 100); // Desain Grafis / 3D Modelling
            $table->text('sampel_portofolio')->nullable(); // JSON file CV / portofolio
            $table->unsignedTinyInteger('komisi_persen')->nullable();
            $table->string('status_verifikasi', 40)->default('Menunggu Verifikasi Admin');
            $table->text('alasan_tolak')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verifikasi_desainer');
    }
};
