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

class Keyword extends Model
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
        'phrase',
        'category_id',
        'fetch_frequency',
        'custom_frequency_hours',
        'data_retention_months',
        'geographic_focus',
        'languages',
        'source_preferences',
        'source_exclusions',
        'send_alerts',
        'alert_conditions',
        'alert_channels',
        'is_active',
        'created_by',
        'last_crawled_at',
        'service_id',
        'crawl_status',
        'next_crawl_at',
        'consecutive_failures',
        'crawl_config',
    ];

    protected $casts = [
        'geographic_focus' => 'array',
        'languages' => 'array',
        'source_preferences' => 'array',
        'source_exclusions' => 'array',
        'send_alerts' => 'boolean',
        'alert_conditions' => 'array',
        'alert_channels' => 'array',
        'is_active' => 'boolean',
        'last_crawled_at' => 'datetime',
        'next_crawl_at' => 'datetime',
        'crawl_config' => 'array',
    ];

    public function sources()
    {
        return $this->belongsToMany(Source::class, 'keyword_source', 'keyword_id', 'source_id');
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
     * Get the service this keyword belongs to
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
     * Scope to filter keywords by service
     */
    public function scopeForService($query, $serviceId)
    {
        return $query->where('service_id', $serviceId);
    }

    /**
     * Get the alert conditions associated with this keyword.
     */
    public function alertConditions(): MorphToMany
    {
        // 'monitorable' is the name of the morph in the pivot table (monitorable_id, monitorable_type)
        // 'monitorable_alert_condition' is the name of the pivot table
        return $this->morphToMany(AlertCondition::class, 'monitorable', 'monitorable_alert_condition');
    }

    /**
     * Scope a query to only include keywords that are due for crawling.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeDueForCrawling(Builder $query): Builder
    {
        // Use the active scope first to filter only active keywords
        return $query->active()->where(function ($q) {
            // Check if it has never been crawled, or if the stored next_crawl_at is now or in the past
            $q->whereNull('last_crawled_at')
                ->orWhere('next_crawl_at', '<=', now());
        });
    }

    /**
     * Get the calculated next crawl time for the current keyword instance.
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

        static::creating(function ($keyword) {
            if (is_null($keyword->next_crawl_at)) {
                $keyword->next_crawl_at = $keyword->getNextCrawlTime();
            }
        });

        static::updating(function ($keyword) {
            // If crawl_status is being set to pending and next_crawl_at is null, set it
            if ($keyword->isDirty('crawl_status') && $keyword->crawl_status === 'pending' && is_null($keyword->next_crawl_at)) {
                $keyword->next_crawl_at = $keyword->getNextCrawlTime();
            }
        });
    }


    public function getTotalCapturedCountAttribute(): int
    {
        return $this->capturedInformation()->count();
    }

    public function getRecentCapturedCountAttribute(): int
    {
        return $this->capturedInformation()
            ->where('date_captured', '>=', now()->subDays(7))
            ->count();
    }

    public function getDataRetentionDate()
    {
        return now()->subMonths($this->data_retention_months);
    }

    public function getAlertOnCaptureAttribute()
    {
        return $this->send_alerts;
    }

    /**
     * Get language codes from stored language IDs for crawler consumption
     */
    public function getLanguageCodesAttribute(): array
    {
        $languageIds = $this->languages ?? [];
        if (empty($languageIds)) {
            return ['fr']; // Default to French
        }
        
        return Language::whereIn('id', $languageIds)
            ->pluck('code')
            ->toArray();
    }

    /**
     * Get country codes from stored geographic focus IDs for crawler consumption
     */
    public function getCountryCodesAttribute(): array
    {
        $geoIds = $this->geographic_focus ?? [];
        if (empty($geoIds)) {
            return ['CM']; // Default to Cameroon
        }
        
        return GeographicFocus::whereIn('id', $geoIds)
            ->pluck('code')
            ->toArray();
    }

    /**
     * Get the primary language code for crawler consumption
     */
    public function getPrimaryLanguageCodeAttribute(): string
    {
        $codes = $this->language_codes;
        return !empty($codes) ? $codes[0] : 'fr';
    }

    /**
     * Get the primary country code for crawler consumption
     */
    public function getPrimaryCountryCodeAttribute(): string
    {
        $codes = $this->country_codes;
        return !empty($codes) ? $codes[0] : 'CM';
    }
}
