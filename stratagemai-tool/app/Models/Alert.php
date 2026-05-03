<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Alert extends Model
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

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'alerts';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'captured_information_id',
        'keyword_id',
        'competitor_id',
        'alert_type',
        'title',
        'message',
        'alert_data',
        'priority',
        'is_read',
        'read_at',
        'channels_sent',
        'service_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'alert_data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'channels_sent' => 'array',
    ];

    /**
     * Scope a query to only include unread alerts.
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope a query to only include read alerts.
     */
    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    /**
     * Get the user that owns the alert.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the captured information that the alert relates to.
     */
    public function capturedInformation()
    {
        return $this->belongsTo(CapturedInformation::class);
    }

    /**
     * Get the keyword that the alert relates to (if applicable).
     */
    public function keyword()
    {
        return $this->belongsTo(Keyword::class);
    }

    /**
     * Get the competitor that the alert relates to (if applicable).
     */
    public function competitor()
    {
        return $this->belongsTo(Competitor::class);
    }

    /**
     * Get the service this alert belongs to
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Scope to filter alerts by service
     */
    public function scopeForService($query, $serviceId)
    {
        return $query->where('service_id', $serviceId);
    }
}
