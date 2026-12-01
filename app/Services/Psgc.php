<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class Psgc
{
    public function provinces(): array
    {
        $region = config('rainwise.region_code');

        return Cache::remember('psgc.provinces.'.$region, now()->addDay(), fn () => $this->get('/regions/'.$region.'/provinces/'));
    }

    public function province(string $code): ?array
    {
        return collect($this->provinces())->firstWhere('code', $code);
    }

    public function municipalities(string $provinceCode): array
    {
        return Cache::remember('psgc.municipalities.'.$provinceCode, now()->addDay(), fn () => $this->get('/provinces/'.$provinceCode.'/cities-municipalities/'));
    }

    public function municipality(string $provinceCode, string $code): ?array
    {
        return collect($this->municipalities($provinceCode))->firstWhere('code', $code);
    }

    private function get(string $path): array
    {
        try {
            $items = Http::connectTimeout(5)->timeout(10)->get(config('services.psgc.url').$path)->throw()->json();
        } catch (ConnectionException|RequestException $e) {
            throw new ApiUnavailable('The PSGC location service is unavailable right now. Please try again in a few minutes.', 0, $e);
        }

        if (! is_array($items)) {
            throw new ApiUnavailable('The PSGC location service sent an unexpected answer. Please try again later.');
        }

        return collect($items)
            ->map(fn ($item) => ['code' => $item['code'], 'name' => $item['name']])
            ->sortBy('name')
            ->values()
            ->all();
    }
}
