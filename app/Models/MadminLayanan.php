<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MadminLayanan extends Model
{
    use HasFactory;

    protected $table = 'katalog_layanan';

    protected $fillable = [
        'id_layanan',
        'kategori',
        'nama_layanan',
        'deskripsi',
        'harga',
        'estimasi_hari',
        'status_aktif',
    ];
}
