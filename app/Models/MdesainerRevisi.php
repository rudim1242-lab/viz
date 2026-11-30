<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class MdesainerRevisi extends Model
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
        'sisa_kuota_revisi' => 'integer',
        'progres'           => 'integer',
        'deadline'          => 'datetime',
    ];

    /**
     * Cek apakah pengerjaan revisi melewati batas waktu (S3-6-b).
     */
    public function isRevisiTerlambat(): bool
    {
        if (!$this->deadline) {
            return false;
        }

        if (in_array($this->status_pesanan, ['Selesai', 'Dibatalkan', 'Menunggu Review'], true)) {
            return false;
        }

        return Carbon::now()->greaterThan($this->deadline);
    }
}
