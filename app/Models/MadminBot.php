<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MadminBot extends Model
{
    use HasFactory;

    protected $table = 'chatbot_faq';

    protected $fillable = [
        'pertanyaan',
        'jawaban',
    ];
}
