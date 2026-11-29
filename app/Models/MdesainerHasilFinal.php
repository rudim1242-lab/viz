<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MdesainerHasilFinal extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id';

    protected $fillable = [
        'no_pesanan',
        'id_klien',
        'id_desainer',
        'id_layanan',
        'paket',
        'judul_pesanan',
        'brief_pesanan',
        'file_hasil_awal',
        'file_hasil_revisi',
        'file_hasil_final',
        'catatan_final',
        'status_pesanan',
        'progres',
        'waktu_selesai',
    ];

    protected $casts = [
        'progres'       => 'integer',
        'waktu_selesai' => 'datetime',
    ];

    /**
     * Cek apakah file master hasil final sudah diunggah oleh desainer.
     */
    public function sudahUnggahFinal(): bool
    {
        return !empty($this->file_hasil_final);
    }
}
