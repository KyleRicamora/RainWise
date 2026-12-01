<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Advisory extends Model
{
    protected $fillable = [
        'location_id',
        'rain_expected',
        'message',
        'forecast',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'rain_expected' => 'boolean',
            'forecast' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
