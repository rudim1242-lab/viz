<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class MklienLacak extends Model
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
        'progres'           => 'integer',
        'sisa_kuota_revisi' => 'integer',
        'deadline'          => 'datetime',
    ];

    /**
     * Hitung keterangan sisa waktu menuju deadline untuk tampilan pelacakan klien.
     */
    public function keteranganDeadline(): string
    {
        if (!$this->deadline) {
            return 'Belum ditentukan';
        }

        if (in_array($this->status_pesanan, ['Selesai', 'Dibatalkan'], true)) {
            return 'Selesai pada ' . $this->deadline->format('d M Y');
        }

        $sekarang = Carbon::now();
        if ($sekarang->greaterThan($this->deadline)) {
            return 'Melewati batas waktu (' . $this->deadline->diffForHumans($sekarang) . ')';
        }

        return 'Sisa waktu: ' . $sekarang->diffForHumans($this->deadline, true);
    }
}
