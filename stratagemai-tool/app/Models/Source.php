<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Source extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string'; 
    public $incrementing = false; 

    protected $fillable = [
        'id',
        'name',
        'type',
        'base_url',
        'endpoint_path',
        'api_key',
        'auth_header',
        'max_results_per_source',
        'enable_javascript_rendering',
        'target_elements_css_selectors',
        'user_agent_pool',
        'proxy_config',
        'crawl_depth_links',
        'include_url_patterns',
        'exclude_url_patterns',
        'rate_limit_ms',
        'timeout_seconds',
        'is_active',
        'is_reachable',
        'last_reachability_check',
        'reachability_error',
        'service_id'
    ];

    protected $casts = [
        'auth_header' => 'array',
        'target_elements_css_selectors' => 'array',
        'user_agent_pool' => 'array',
        'proxy_config' => 'array',
        'include_url_patterns' => 'array',
        'exclude_url_patterns' => 'array',
        'enable_javascript_rendering' => 'boolean',
        'is_active' => 'boolean',
        'is_reachable' => 'boolean',
        'last_reachability_check' => 'datetime',
        'timeout_seconds' => 'integer',
        'rate_limit_ms' => 'integer',
        'max_results_per_source' => 'integer',
        'crawl_depth_links' => 'integer',
    ];

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_source', 'source_id', 'category_id');
    }


    public function keywords()
    {
        return $this->belongsToMany(Keyword::class, 'keyword_source', 'source_id', 'keyword_id');
    }

    public function competitors()
    {
        return $this->belongsToMany(Competitor::class, 'competitor_source', 'source_id', 'competitor_id');
    }
}
