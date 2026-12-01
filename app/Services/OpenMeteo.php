<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OpenMeteo
{
    public function geocode(string $name, string $province): ?array
    {
        $query = trim(preg_replace(['/\s*\(.*?\)/', '/^City of\s+/i', '/\s+City$/i'], '', $name));

        $results = Cache::remember('open-meteo.geocode.'.md5($query), now()->addWeek(), function () use ($query) {
            try {
                return Http::connectTimeout(5)->timeout(10)->get(config('services.open_meteo.geocoding_url').'/search', [
                    'name' => $query,
                    'count' => 20,
                    'language' => 'en',
                    'format' => 'json',
                    'countryCode' => 'PH',
                ])->throw()->json('results') ?? [];
            } catch (ConnectionException|RequestException $e) {
                throw new ApiUnavailable('The Open-Meteo geocoding service is unavailable right now. Please try again in a few minutes.', 0, $e);
            }
        });

        $region = collect($results)->where('admin1', config('rainwise.region_name'));
        $match = $region->first(fn ($result) => str_contains($result['admin2'] ?? '', $province)) ?? $region->first();

        return $match ? ['latitude' => (float) $match['latitude'], 'longitude' => (float) $match['longitude']] : null;
    }

    public function daily(float $latitude, float $longitude): array
    {
        $key = 'open-meteo.daily.'.round($latitude, 3).','.round($longitude, 3);

        return Cache::remember($key, now()->addMinutes(30), function () use ($latitude, $longitude) {
            try {
                $daily = Http::connectTimeout(5)->timeout(10)->get(config('services.open_meteo.forecast_url').'/forecast', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max',
                    'timezone' => config('rainwise.timezone'),
                    'forecast_days' => config('rainwise.forecast_days'),
                ])->throw()->json('daily');
            } catch (ConnectionException|RequestException $e) {
                throw new ApiUnavailable('The Open-Meteo forecast service is unavailable right now. Please try again in a few minutes.', 0, $e);
            }

            if (empty($daily['time'])) {
                throw new ApiUnavailable('The Open-Meteo forecast service sent no forecast for this place. Please try again later.');
            }

            $days = [];

            foreach ($daily['time'] as $i => $date) {
                $code = (int) ($daily['weather_code'][$i] ?? 0);

                $days[] = [
                    'date' => $date,
                    'code' => $code,
                    'condition' => $this->condition($code),
                    'max' => (int) round((float) ($daily['temperature_2m_max'][$i] ?? 0)),
                    'min' => (int) round((float) ($daily['temperature_2m_min'][$i] ?? 0)),
                    'probability' => (int) ($daily['precipitation_probability_max'][$i] ?? 0),
                    'amount' => round((float) ($daily['precipitation_sum'][$i] ?? 0), 1),
                ];
            }

            return $days;
        });
    }

    public function condition(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear sky',
            $code === 1 => 'Mainly clear',
            $code === 2 => 'Partly cloudy',
            $code === 3 => 'Overcast',
            in_array($code, [45, 48]) => 'Fog',
            $code >= 51 && $code <= 57 => 'Drizzle',
            $code >= 61 && $code <= 67 => 'Rain',
            $code >= 71 && $code <= 77 => 'Snow',
            $code >= 80 && $code <= 82 => 'Rain showers',
            $code >= 95 => 'Thunderstorm',
            default => 'Unknown',
        };
    }
}
