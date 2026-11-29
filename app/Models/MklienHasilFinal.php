<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

class MklienHasilFinal extends Model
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
     * Cek apakah pesanan sudah selesai dan file hasil final siap diunduh klien.
     */
    public function siapDiunduh(): bool
    {
        return $this->status_pesanan === 'Selesai'
            && !empty($this->file_hasil_final)
            && File::exists(public_path($this->file_hasil_final));
    }

    /**
     * Hitung ukuran file hasil final secara terbaca (KB / MB / GB).
     */
    public function ukuranFileFinal(): string
    {
        if (empty($this->file_hasil_final) || !File::exists(public_path($this->file_hasil_final))) {
            return '-';
        }

        $bytes = File::size(public_path($this->file_hasil_final));
        $unit = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($unit) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $unit[$i];
    }
}
