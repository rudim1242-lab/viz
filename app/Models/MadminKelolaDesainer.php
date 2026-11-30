<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MadminKelolaDesainer extends Model
{
    use HasFactory;

    protected $table = 'kelola_desainer';

    protected $fillable = [
        'id_user',
        'nama',
        'no_whatsapp',
        'email',
        'tipe_desainer',
        'spesialisasi',
        'komisi_persen',
        'pesanan_aktif',
        'status_ketersediaan',
        'status_akun',
        'alasan_nonaktif',
    ];
}
