<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MadminVerifikasi extends Model
{
    use HasFactory;

    protected $table = 'verifikasi_desainer';

    protected $fillable = [
        'id_user',
        'nama',
        'no_whatsapp',
        'email',
        'spesialisasi',
        'sampel_portofolio',
        'komisi_persen',
        'status_verifikasi',
        'alasan_tolak',
    ];
}
