<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany; // Import MorphToMany
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class AlertCondition extends Model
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
        'description',
        'condition_type',
        'condition_parameters',
        'is_active',
        'severity',
        'threshold_type',
        'threshold_value',
        'time_window_minutes',
        'must_match_all',
        'custom_message_template',
        'cooldown_minutes',
        'created_by',
    ];

    protected $casts = [
        'condition_parameters' => 'array',
        'is_active' => 'boolean',
        'threshold_value' => 'decimal:4',
        'time_window_minutes' => 'integer',
        'must_match_all' => 'boolean',
        'cooldown_minutes' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the users subscribed to this alert condition.
     * Uses the 'user_alert_condition_subscriptions' pivot table.
     */
    public function subscribers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_alert_condition_subscriptions', 'alert_condition_id', 'user_id');
    }
    /**
     * Get the user who created the alert condition.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get all of the keywords that are assigned this alert condition.
     */
    public function keywords(): MorphToMany
    {
        return $this->morphedByMany(Keyword::class, 'monitorable', 'monitorable_alert_condition');
    }

    /**
     * Get all of the competitors that are assigned this alert condition.
     */
    public function competitors(): MorphToMany
    {
        return $this->morphedByMany(Competitor::class, 'monitorable', 'monitorable_alert_condition');
    }
}
