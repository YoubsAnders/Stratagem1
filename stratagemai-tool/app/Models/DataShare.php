<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class DataShare extends Model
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
        'captured_information_id',
        'channel',
        'recipient',
        'custom_message',
        'share_data',
        'delivery_confirmed',
        'delivered_at',
        'delivery_error',
    ];

    protected $casts = [
        'share_data' => 'array',
        'delivery_confirmed' => 'boolean',
        'delivered_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function capturedInformation(): BelongsTo
    {
        return $this->belongsTo(CapturedInformation::class);
    }

    public function scopeDelivered($query)
    {
        return $query->where('delivery_confirmed', true);
    }

    public function scopePending($query)
    {
        return $query->where('delivery_confirmed', false)->whereNull('delivery_error');
    }

    public function scopeFailed($query)
    {
        return $query->whereNotNull('delivery_error');
    }

    public function markAsDelivered(): void
    {
        $this->update([
            'delivery_confirmed' => true,
            'delivered_at' => now(),
            'delivery_error' => null,
        ]);
    }

    public function markAsFailed(string $error): void
    {
        $this->update([
            'delivery_confirmed' => false,
            'delivery_error' => $error,
        ]);
    }
}
