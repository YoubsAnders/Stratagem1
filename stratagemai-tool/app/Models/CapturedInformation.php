<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Facades\DB;
use App\Models\Keyword;
use App\Models\Competitor;

class CapturedInformation extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'title',
        'summary',
        'source',
        'link_to_source',
        'date_published',
        'date_captured',
        'monitorable_type',
        'monitorable_id',
        'sentiment',
        'sentiment_score',
        'key_entities',
        'topic_tags',
        'geographic_focus',
        'source_location',
        'language',
        'content_type',
        'content_hash',
        'original_content_s3_url',
        'original_content_excerpt',
        'full_content',
        'crawl_metadata',
        'is_processed',
        'service_id',
    ];

    protected $casts = [
        'date_published' => 'datetime',
        'date_captured' => 'datetime',
        'sentiment_score' => 'decimal:4',
        'key_entities' => 'array',
        'topic_tags' => 'array',
        'geographic_focus' => 'array',
        'crawl_metadata' => 'array',
        'is_processed' => 'boolean',
    ];

    protected $appends = [
        'sentiment_color',
        'sentiment_icon',
        'formatted_sentiment_score',
        'short_summary',
        'related_entity',
        'has_original_content',
        'formatted_date_captured',
    ];

    // ----------------- Relationships -----------------
    public function monitorable()
    {
        return $this->morphTo();
    }
    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class)->latest();
    }
    public function dataShares(): HasMany
    {
        return $this->hasMany(DataShare::class)->latest();
    }
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function contentHash(): HasMany
    {
        return $this->hasMany(ContentHash::class);
    }

    // ----------------- Scopes -----------------
    public function scopeWithMonitorable($query, $type, $id)
    {
        return $query->where([
            'monitorable_type' => $type,
            'monitorable_id' => $id
        ]);
    }

    public function scopeForService($query, $serviceId)
    {
        return $query->where('service_id', $serviceId);
    }

    public function scopeByDateRange(Builder $query, $startDate, $endDate): Builder
    {
        return $query->whereBetween('date_captured', [
            $startDate instanceof \DateTimeInterface ? $startDate : now()->parse($startDate),
            $endDate instanceof \DateTimeInterface ? $endDate : now()->parse($endDate),
        ]);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        // Use PostgreSQL full-text search
        return $query->whereRaw("search_vector @@ plainto_tsquery('english', ?)", [$term]);
    }

    public function scopeRecentFirst(Builder $query): Builder
    {
        return $query->orderBy('date_captured', 'desc');
    }

    public function scopeUnprocessed(Builder $query): Builder
    {
        return $query->where('is_processed', false);
    }

    public function scopeProcessed(Builder $query): Builder
    {
        return $query->where('is_processed', true);
    }

    // ----------------- Accessors -----------------
    public function getSentimentColorAttribute(): string
    {
        return match ($this->sentiment) {
            'positive' => 'success',
            'negative' => 'danger',
            'neutral'  => 'secondary',
            default    => 'light',
        };
    }

    public function getSentimentIconAttribute(): string
    {
        return match ($this->sentiment) {
            'positive' => 'bi-emoji-smile',
            'negative' => 'bi-emoji-frown',
            'neutral'  => 'bi-emoji-neutral',
            default    => 'bi-dash-circle',
        };
    }

    public function getFormattedSentimentScoreAttribute(): ?string
    {
        return $this->sentiment_score !== null
            ? (($this->sentiment_score >= 0 ? '+' : '') . number_format((float)$this->sentiment_score, 2))
            : null;
    }

    public function getShortSummaryAttribute(): ?string
    {
        return $this->summary ? substr($this->summary, 0, 100) : null;
    }

    public function getRelatedEntityAttribute(): string
    {
        // Temporarily simplified to avoid column conflicts
        return match ($this->monitorable_type) {
            Keyword::class    => "Keyword",
            Competitor::class => "Competitor", 
            default           => 'General',
        };
    }

    public function getHasOriginalContentAttribute(): bool
    {
        return !empty($this->original_content_s3_url) || !empty($this->original_content_excerpt);
    }

    public function getFormattedDateCapturedAttribute(): string
    {
        // Return a properly formatted relative time
        return $this->date_captured ? $this->date_captured->diffForHumans() : 'Unknown';
    }

    public function getTopicTagsAsString(): string
    {
        return implode(', ', $this->topic_tags ?? []);
    }

    public function getGeographicFocusAsString(): string
    {
        return implode(', ', $this->geographic_focus ?? []);
    }

    public function getSourceLocationAsString(): string
    {
        return $this->source_location ?? '';
    }

    // Safe accessors for polymorphic relationship - temporarily avoiding direct relationship access
    public function getMonitorableNameAttribute(): ?string
    {
        // Temporarily return a safe value without accessing the relationship
        return match ($this->monitorable_type) {
            Keyword::class    => 'Keyword',
            Competitor::class => 'Competitor',
            default           => 'Unknown',
        };
    }

    public function getMonitorableRelationshipTypeAttribute(): ?string
    {
        // Temporarily return null to avoid relationship access
        return null;
    }

    // ----------------- Mutators -----------------
    public function setCrawlMetadataAttribute($value): void
    {
        $this->attributes['crawl_metadata'] = is_array($value)
            ? json_encode($value)
            : $value;
    }

    public function setDateCapturedAttribute($value): void
    {
        // Ensure date_captured is always stored in UTC
        if ($value) {
            $this->attributes['date_captured'] = is_string($value) 
                ? \Carbon\Carbon::parse($value)->utc() 
                : $value->utc();
        }
    }

    public function setDatePublishedAttribute($value): void
    {
        // Ensure date_published is always stored in UTC
        if ($value) {
            $this->attributes['date_published'] = is_string($value) 
                ? \Carbon\Carbon::parse($value)->utc() 
                : $value->utc();
        }
    }

    // ----------------- Business Logic -----------------
    public function markAsProcessed(): bool
    {
        return $this->update(['is_processed' => true]);
    }

    // ----------------- Model Events -----------------
    protected static function booted()
    {
        // Delete associated content hash when captured data is deleted
        static::deleting(function ($capturedInfo) {
            if ($capturedInfo->content_hash) {
                DB::table('content_hashes')
                    ->where('content_hash', $capturedInfo->content_hash)
                    ->delete();
            }
        });
    }
}
