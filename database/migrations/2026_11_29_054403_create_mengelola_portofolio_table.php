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
        Schema::create('mengelola_portofolio', function (Blueprint $table) {
            $table->id();
            $table->string('id_portofolio', 20)->unique();
            $table->unsignedBigInteger('id_desainer')->default(1)->index();
            $table->string('kategori', 50);
            $table->string('nama_karya', 90);
            $table->text('deskripsi');
            $table->string('file_karya', 255);
            $table->string('tipe_file', 20)->default('image');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mengelola_portofolio');
    }
};
