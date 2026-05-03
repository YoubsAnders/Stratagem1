<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Carbon\Carbon; // Import Carbon for date manipulation

class Competitor extends Model
{
    use HasFactory, HasUuids;

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    protected $fillable = [
        'name',
        'website',
        'category_id',
        'service_id',
        'relationship_type',
        'fetch_frequency',
        'custom_frequency_hours',
        'social_media_handles',
        'key_products_services',
        'industry',
        'track_financial_info',
        'key_personnel',
        'last_crawled_at',
        'is_active',
        'created_by',
        'crawl_status',
        'next_crawl_at',
        'consecutive_failures',
        'crawl_config',
    ];

    protected $casts = [
        'social_media_handles' => 'array',
        'key_products_services' => 'array',
        'track_financial_info' => 'boolean',
        'key_personnel' => 'array',
        'last_crawled_at' => 'datetime',
        'is_active' => 'boolean',
        'next_crawl_at' => 'datetime',
        'crawl_config' => 'array',
    ];

    /**
     * Mutator for key_products_services to ensure it's always an array
     * This prevents the character splitting bug in the crawler
     */
    public function setKeyProductsServicesAttribute($value)
    {
        if (is_string($value)) {
            // Convert string to array by splitting on newlines
            $value = array_filter(array_map('trim', explode("\n", $value)));
        } elseif (!is_array($value)) {
            $value = [];
        }
        
        // Ensure all items are strings and not empty
        $value = array_filter($value, function($item) {
            return is_string($item) && strlen(trim($item)) > 0;
        });
        
        $this->attributes['key_products_services'] = json_encode(array_values($value));
    }

    /**
     * Mutator for key_personnel to ensure it's always an array
     * This prevents the character splitting bug in the crawler
     */
    public function setKeyPersonnelAttribute($value)
    {
        if (is_string($value)) {
            // Convert string to array by splitting on newlines
            $value = array_filter(array_map('trim', explode("\n", $value)));
        } elseif (!is_array($value)) {
            $value = [];
        }
        
        // Ensure all items are strings and not empty
        $value = array_filter($value, function($item) {
            return is_string($item) && strlen(trim($item)) > 0;
        });
        
        $this->attributes['key_personnel'] = json_encode(array_values($value));
    }

    /**
     * Accessor to ensure key_products_services is always an array
     */
    public function getKeyProductsServicesAttribute($value)
    {
        $decoded = json_decode($value, true);
        
        if (!is_array($decoded)) {
            return [];
        }
        
        // Double-check: if any item is not a string, filter it out
        return array_filter($decoded, function($item) {
            return is_string($item) && strlen(trim($item)) > 0;
        });
    }

    /**
     * Accessor to ensure key_personnel is always an array
     */
    public function getKeyPersonnelAttribute($value)
    {
        $decoded = json_decode($value, true);
        
        if (!is_array($decoded)) {
            return [];
        }
        
        // Double-check: if any item is not a string, filter it out
        return array_filter($decoded, function($item) {
            return is_string($item) && strlen(trim($item)) > 0;
        });
    }

    // Mutator for social_platforms (assuming it's derived from social_media_handles)
    public function getSocialPlatformsAttribute()
    {
        $platforms = [];
        if (is_array($this->social_media_handles)) {
            foreach ($this->social_media_handles as $handle) {
                if (str_contains($handle, 'facebook.com')) {
                    $platforms[] = 'facebook';
                } elseif (str_contains($handle, 'twitter.com') || str_contains($handle, 'x.com')) {
                    $platforms[] = 'twitter';
                } elseif (str_contains($handle, 'linkedin.com')) {
                    $platforms[] = 'linkedin';
                } elseif (str_contains($handle, 'instagram.com')) {
                    $platforms[] = 'instagram';
                }
                // Add more platforms as needed
            }
        }
        return array_unique($platforms);
    }

    public function sources()
    {
        return $this->belongsToMany(Source::class, 'competitor_source', 'competitor_id', 'source_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the service this competitor belongs to
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function capturedInformation(): MorphMany
    {
        return $this->morphMany(CapturedInformation::class, 'monitorable');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter competitors by service
     */
    public function scopeForService($query, $serviceId)
    {
        return $query->where('service_id', $serviceId);
    }

    /**
     * Get the alert conditions associated with this competitor.
     */
    public function alertConditions(): MorphToMany
    {
        // 'monitorable' is the name of the morph in the pivot table (monitorable_id, monitorable_type)
        // 'monitorable_alert_condition' is the name of the pivot table
        return $this->morphToMany(AlertCondition::class, 'monitorable', 'monitorable_alert_condition');
    }

    /**
     * Scope a query to only include competitors that are due for crawling.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeDueForCrawling(Builder $query): Builder
    {
        // Use the active scope first to filter only active competitors
        return $query->active()->where(function ($q) {
            // Check if it has never been crawled, or if the stored next_crawl_at is now or in the past
            $q->whereNull('last_crawled_at')
                ->orWhere('next_crawl_at', '<=', now());
        });
    }

    /**
     * Get the calculated next crawl time for the current competitor instance.
     * This method is intended to be called on a specific model instance.
     *
     * @return \Illuminate\Support\Carbon
     */
    public function getNextCrawlTime()
    {
        // If last_crawled_at is null, it means it's never been crawled, so it's due now.
        if (!$this->last_crawled_at) {
            return now();
        }

        // Calculate the next crawl time based on fetch_frequency
        return match ($this->fetch_frequency) {
            'hourly' => $this->last_crawled_at->addHour(),
            'daily' => $this->last_crawled_at->addDay(),
            'weekly' => $this->last_crawled_at->addWeek(),
            'monthly' => $this->last_crawled_at->addMonth(),
            // For custom frequency, use custom_frequency_hours, defaulting to 24 if null
            'custom' => $this->last_crawled_at->addHours($this->custom_frequency_hours ?? 24),
            // Default to daily if frequency is not recognized or set
            default => $this->last_crawled_at->addDay(),
        };
    }

    /**
     * Boot method to ensure next_crawl_at is always set
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($competitor) {
            if (is_null($competitor->next_crawl_at)) {
                $competitor->next_crawl_at = $competitor->getNextCrawlTime();
            }
        });

        static::updating(function ($competitor) {
            // If crawl_status is being set to pending and next_crawl_at is null, set it
            if ($competitor->isDirty('crawl_status') && $competitor->crawl_status === 'pending' && is_null($competitor->next_crawl_at)) {
                $competitor->next_crawl_at = $competitor->getNextCrawlTime();
            }
        });
    }

}
