<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MklienHasil extends Model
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
        'catatan_desainer',
        'catatan_revisi',
        'alasan_komplain',
        'bukti_komplain',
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
     * Cek apakah klien masih memiliki kuota revisi (S4-7-a).
     */
    public function punyaKuotaRevisi(): bool
    {
        return (int) $this->sisa_kuota_revisi > 0;
    }

    /**
     * Ambil path file hasil terbaru (prioritaskan hasil revisi jika ada).
     */
    public function fileHasilTerbaru(): ?string
    {
        return !empty($this->file_hasil_revisi)
            ? $this->file_hasil_revisi
            : $this->file_hasil_awal;
    }
}
