<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait ServiceScoped
{
    /**
     * Boot the service scoped trait for a model.
     *
     * @return void
     */
    public static function bootServiceScoped()
    {
        static::addGlobalScope('service', function (Builder $builder) {
            if (Auth::check() && Auth::user()->service_id) {
                $builder->where('service_id', Auth::user()->service_id);
            }
        });

        static::creating(function (Model $model) {
            if (Auth::check() && Auth::user()->service_id) {
                $model->service_id = Auth::user()->service_id;
            }
        });
    }

    /**
     * Get the current user's service ID
     */
    public function getCurrentServiceId(): ?string
    {
        return Auth::check() ? Auth::user()->service_id : null;
    }

    /**
     * Scope a query to include all services (bypass service scoping)
     */
    public function scopeWithAllServices(Builder $query): Builder
    {
        return $query->withoutGlobalScope('service');
    }

    /**
     * Scope a query to a specific service
     */
    public function scopeForService(Builder $query, string $serviceId): Builder
    {
        return $query->withoutGlobalScope('service')->where('service_id', $serviceId);
    }
}
