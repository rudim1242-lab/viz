<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('komplain')) {
            Schema::create('komplain', function (Blueprint $table) {
                $table->id();
                $table->string('no_tiket', 30)->unique();
                $table->foreignId('id_pesanan')->constrained('pesanan')->cascadeOnDelete();
                $table->foreignId('id_klien')->constrained('users')->cascadeOnDelete();
                $table->foreignId('id_desainer')->nullable()->constrained('users')->nullOnDelete();
                $table->string('kategori_komplain', 80)->default('Ketidaksesuaian Hasil');
                $table->text('deskripsi');
                $table->string('bukti_lampiran', 255)->nullable();
                $table->string('status_komplain', 30)->default('Diterima'); // Diterima / Diproses / Selesai / Ditolak
                $table->text('tanggapan_admin')->nullable();
                $table->string('tindakan_admin', 50)->nullable(); // Proses Refund / Re-assign Desainer
                $table->unsignedBigInteger('nominal_refund')->nullable();
                $table->string('metode_refund', 80)->nullable();
                $table->unsignedBigInteger('id_desainer_pengganti')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('komplain');
    }
};
