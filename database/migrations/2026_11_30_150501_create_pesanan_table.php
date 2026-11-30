<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('no_pesanan', 30)->unique();
            $table->foreignId('id_klien')->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_layanan')->constrained('katalog_layanan')->restrictOnDelete();
            $table->foreignId('id_desainer')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis_pekerjaan', 120);
            $table->string('paket_layanan', 50); // Basic / Standard / Premium
            $table->string('nama_proyek', 150);
            $table->text('deskripsi');
            $table->date('deadline');
            $table->string('format_hasil', 120);
            $table->string('mode_desainer', 30)->default('Otomatis'); // Otomatis / Pilih Sendiri
            $table->string('file_referensi', 255)->nullable();
            $table->string('link_referensi', 500)->nullable();
            $table->unsignedBigInteger('total_harga');
            $table->unsignedTinyInteger('kuota_revisi')->default(3);
            $table->string('status_bayar', 40)->default('Menunggu Pembayaran'); // Menunggu Pembayaran / Lunas / Gagal
            $table->string('status_pengerjaan', 40)->default('Antrean'); // Antrean / Dikerjakan / Revisi / Selesai / Batal
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
