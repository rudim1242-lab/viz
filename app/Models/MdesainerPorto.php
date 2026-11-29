<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MdesainerPorto extends Model
{
    use HasFactory;

    protected $table = 'mengelola_portofolio';

    protected $fillable = [
        'id_portofolio',
        'id_desainer',
        'kategori',
        'nama_karya',
        'deskripsi',
        'file_karya',
        'tipe_file',
    ];
}
