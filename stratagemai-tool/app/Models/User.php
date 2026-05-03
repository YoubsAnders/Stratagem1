<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles, HasUuids;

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
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'locale',
        'is_active',
        'last_login_at',
        'created_by',
        'service_id',
        'enable_two_factor',
        'alert_channels',          // Added for alert preferences
        'is_subscribed_to_alerts', // Added for alert preferences
        'phone',
        'job_title',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'enable_two_factor' => 'boolean',
            'alert_channels' => 'array',
            'is_subscribed_to_alerts' => 'boolean',
        ];
    }

    /**
     * Get the alert conditions this user is subscribed to.
     * Uses the 'user_alert_condition_subscriptions' pivot table.
     */
    public function alertConditions(): BelongsToMany
    {
        return $this->belongsToMany(AlertCondition::class, 'user_alert_condition_subscriptions', 'user_id', 'alert_condition_id');
    }
    /**
     * The alerts that belong to the user.
     */
    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function createdUsers(): HasMany
    {
        return $this->hasMany(User::class, 'created_by');
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(\App\Models\Keyword::class, 'created_by');
    }

    public function competitors(): HasMany
    {
        return $this->hasMany(\App\Models\Competitor::class, 'created_by');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(\App\Models\Category::class, 'created_by');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(\App\Models\Alert::class, 'user_id');
    }

    /**
     * Service this user belongs to
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Services managed by this user
     */
    public function managedServices(): HasMany
    {
        return $this->hasMany(Service::class, 'manager_id');
    }

    /**
     * Scope to filter users by service
     */
    public function scopeForService($query, $serviceId)
    {
        return $query->where('service_id', $serviceId);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getDisplayRoleAttribute(): string
    {
        return $this->roles->first()?->name ?? 'No Role';
    }

    public function getPermissionListAttribute(): array
    {
        return $this->getAllPermissions()->pluck('name')->toArray();
    }

    public function isSuperAdmin(): bool
    {
        return $this->roles->first()?->name === 'Super Admin';
    }


}
