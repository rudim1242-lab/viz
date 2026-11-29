<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MadminKomplain extends Model
{
    protected $table = 'komplain';
    protected $primaryKey = 'id';

    protected $fillable = [
        'kode_komplain',
        'id_pesanan',
        'id_klien',
        'kategori_komplain',
        'alasan_komplain',
        'bukti_komplain',
        'tanggapan_admin',
        'keputusan_mediasi',
        'status_komplain',
    ];
}
