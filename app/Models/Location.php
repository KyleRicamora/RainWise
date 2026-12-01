<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Location extends Model
{
    protected $fillable = [
        'province_code',
        'province_name',
        'municipality_code',
        'municipality_name',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function advisories(): HasMany
    {
        return $this->hasMany(Advisory::class);
    }

    public function latestAdvisory(): HasOne
    {
        return $this->hasOne(Advisory::class)->latestOfMany();
    }

    public function record(array $result): Advisory
    {
        $latest = $this->latestAdvisory()->first();

        if ($latest && $latest->message === $result['message'] && $latest->created_at->gt(now()->subHours(6))) {
            return $latest;
        }

        return $this->advisories()->create([
            'rain_expected' => $result['rain_expected'],
            'message' => $result['message'],
            'forecast' => $result['days'],
        ]);
    }
}
