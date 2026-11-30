<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MklienKomplain extends Model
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
        'status_komplain',
    ];
}
