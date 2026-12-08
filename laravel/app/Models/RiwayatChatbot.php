<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatChatbot extends Model
{
    use HasFactory;

    protected $table = 'riwayat_chatbots';

    protected $fillable = [
        'user_id',
        'session_id',
        'judul',
        'prompt_pengguna',
        'respon_ai',
    ];
}