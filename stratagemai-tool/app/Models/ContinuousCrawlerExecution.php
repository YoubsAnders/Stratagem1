<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContinuousCrawlerExecution extends Model
{
    protected $fillable = [
        'execution_id',
        'status',
        'targets',
        'results',
        'resource_usage',
        'started_at',
        'completed_at',
        'error_message',
        'retry_count'
    ];

    protected $casts = [
        'targets' => 'array',
        'results' => 'array',
        'resource_usage' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime'
    ];
}
