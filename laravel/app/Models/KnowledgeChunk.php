<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeChunk extends Model
{
    protected $fillable = [
        'source_document',
        'category',
        'page_reference',
        'content',
        'embedding',
    ];

    protected $casts = [
        'embedding' => 'array',
    ];
}