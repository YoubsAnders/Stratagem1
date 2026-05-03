<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIUsageLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'model',
        'tokens_used',
        'cost',
        'request_type',
        'user_id',
        'metadata'
    ];

    protected $casts = [
        'cost' => 'decimal:4',
        'tokens_used' => 'integer',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the user that made the AI request
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for current month usage
     */
    public function scopeCurrentMonth($query)
    {
        return $query->whereYear('created_at', date('Y'))
                    ->whereMonth('created_at', date('m'));
    }

    /**
     * Scope by model type
     */
    public function scopeByModel($query, string $model)
    {
        return $query->where('model', $model);
    }

    /**
     * Scope by request type
     */
    public function scopeByRequestType($query, string $type)
    {
        return $query->where('request_type', $type);
    }
}
