<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrawlerNotification extends Model
{
    protected $fillable = [
        'type',
        'title',
        'message',
        'metadata',
        'is_read',
        'read_at'
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime'
    ];
}
