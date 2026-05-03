<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class SourcePreference extends Model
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
        'source_name',
        'source_url',
        'code',
        'source_description',
        'source_category_id',
        'is_active',
    ];


    public function category()
    {
        return $this->belongsTo(SourceCategory::class, 'source_category_id');
    }

    // Scopes
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('source_name');
    }

    public function scopeByCategory(Builder $query, string $source_category_id): Builder
    {
        return $query->where('source_category_id', $source_category_id);
    }

    // Helper methods
    public static function getOptions(): array
    {
        return static::active()
            ->ordered()
            ->pluck('source_name', 'id')
            ->toArray();
    }

    public static function getOptionsByCategory(): array
    {
        return static::active()
            ->ordered()
            ->get()
            ->groupBy('source_category_id')
            ->map(function ($items) {
                return $items->pluck('source_name', 'source_description')->toArray();
            })
            ->toArray();
    }
}
