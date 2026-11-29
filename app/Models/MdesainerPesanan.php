<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class MdesainerPesanan extends Model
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
        'file_referensi',
        'link_referensi',
        'file_hasil_awal',
        'file_hasil_revisi',
        'catatan_desainer',
        'catatan_revisi',
        'sisa_kuota_revisi',
        'progres',
        'status_pesanan',
        'deadline',
    ];

    protected $casts = [
        'deadline' => 'datetime',
        'progres'  => 'integer',
    ];

    /**
     * Cek apakah pesanan melewati batas waktu (S3-6-b: Waktu_Sekarang > Deadline).
     */
    public function isTerlambat(): bool
    {
        if (!$this->deadline) {
            return false;
        }

        $statusSelesai = ['Selesai', 'Dibatalkan'];
        if (in_array($this->status_pesanan, $statusSelesai, true)) {
            return false;
        }

        return Carbon::now()->greaterThan($this->deadline);
    }
}
