<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentHash extends Model
{
    protected $table = 'content_hashes';
    
    protected $fillable = [
        'content_hash',
        'url_hash',
        'captured_information_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Get the captured information that owns this content hash.
     */
    public function capturedInformation(): BelongsTo
    {
        return $this->belongsTo(CapturedInformation::class);
    }
}
