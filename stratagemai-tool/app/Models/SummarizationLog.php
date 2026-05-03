<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class SummarizationLog extends Model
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
        'user_id',
        'entities_involved',
        'date_from',
        'date_to',
        'prompt',
        'length',
        'format',
        'summary',
        'word_count',
        'processing_time',
        'tokens_used',
        'cost_estimate',
        'captured_information_ids',
    ];

    protected $casts = [
        'date_from' => 'date',
        'date_to' => 'date',
        'word_count' => 'integer',
        'processing_time' => 'decimal:2',
        'tokens_used' => 'integer',
        'entities_involved' => 'array',
        'captured_information_ids' => 'array',
        'cost_estimate' => 'decimal:4',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monitorable()
    {
        return $this->morphTo();
    }

    public function getLengthLabelAttribute(): string
    {
        return match ($this->length) {
            'short' => 'Short (1-2 paragraphs)',
            'medium' => 'Medium (3-5 paragraphs)',
            'long' => 'Long (detailed report)',
            default => 'Unknown',
        };
    }

    public function getFormatLabelAttribute(): string
    {
        return match ($this->format) {
            'bullet_points' => 'Bullet Points',
            'paragraph' => 'Paragraph',
            'executive_summary' => 'Executive Summary',
            default => 'Unknown',
        };
    }
}
