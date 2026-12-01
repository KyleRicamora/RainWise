<?php

namespace App\Services;

class RainAdvisor
{
    public function __construct(private Psgc $psgc, private OpenMeteo $openMeteo)
    {
    }

    public function place(string $provinceCode, string $municipalityCode): ?array
    {
        $province = $this->psgc->province($provinceCode);
        $municipality = $province ? $this->psgc->municipality($provinceCode, $municipalityCode) : null;

        if (! $municipality) {
            return null;
        }

        $coordinates = $this->openMeteo->geocode($municipality['name'], $province['name']);

        if (! $coordinates) {
            return null;
        }

        return [
            'province_code' => $province['code'],
            'province_name' => $province['name'],
            'municipality_code' => $municipality['code'],
            'municipality_name' => $municipality['name'],
            'latitude' => $coordinates['latitude'],
            'longitude' => $coordinates['longitude'],
        ];
    }

    public function advise(float $latitude, float $longitude): array
    {
        $days = array_map(function ($day) {
            $day['rain'] = $day['probability'] >= config('rainwise.rain_probability')
                && $day['amount'] >= config('rainwise.rain_amount');

            return $day;
        }, $this->openMeteo->daily($latitude, $longitude));

        $rainDays = array_values(array_filter($days, fn ($day) => $day['rain']));

        return [
            'days' => $days,
            'rain_expected' => count($rainDays) > 0,
            'message' => count($rainDays) > 0 ? 'Rain expected. No watering needed.' : 'Water your crops.',
            'rain_days' => array_column($rainDays, 'date'),
        ];
    }
}
