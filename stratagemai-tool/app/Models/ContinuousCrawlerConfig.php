<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContinuousCrawlerConfig extends Model
{
    protected $table = 'continuous_crawler_config';
    
    protected $fillable = [
        'key',
        'value',
        'description'
    ];

    protected $casts = [
        'value' => 'array'
    ];
}
