<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Service extends Model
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
        'code',
        'manager_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the manager of this service
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Get all users in this service
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'service_id');
    }

    /**
     * Get all categories in this service
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'service_id');
    }

    /**
     * Get all keywords in this service
     */
    public function keywords(): HasMany
    {
        return $this->hasMany(Keyword::class, 'service_id');
    }

    /**
     * Get all competitors in this service
     */
    public function competitors(): HasMany
    {
        return $this->hasMany(Competitor::class, 'service_id');
    }

    /**
     * Get all captured information in this service
     */
    public function capturedInformation(): HasMany
    {
        return $this->hasMany(CapturedInformation::class, 'service_id');
    }

    /**
     * Get all alerts in this service
     */
    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class, 'service_id');
    }

    /**
     * Get all settings in this service
     */
    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class, 'service_id');
    }

    /**
     * Scope to get only active services
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the display name with code
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->code ? "{$this->name} ({$this->code})" : $this->name;
    }

    /**
     * Get users count for this service
     */
    public function getUsersCountAttribute(): int
    {
        return $this->users()->count();
    }
}
