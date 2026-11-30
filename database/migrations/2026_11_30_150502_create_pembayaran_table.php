<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pesanan')->constrained('pesanan')->cascadeOnDelete();
            $table->string('metode_pembayaran', 50); // Transfer Bank / E-Wallet / QRIS
            $table->string('penyedia_pembayaran', 120); // BCA / BNI / GoPay / OVO / QRIS, dll.
            $table->unsignedBigInteger('jumlah_bayar');
            $table->string('status_verifikasi', 30)->default('Terverifikasi'); // Terverifikasi / Pending
            $table->timestamp('waktu_bayar')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
