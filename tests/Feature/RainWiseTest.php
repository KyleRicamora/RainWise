<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RainWiseTest extends TestCase
{
    use RefreshDatabase;

    private const PROVINCES = 'psgc.gitlab.io/api/regions/020000000/provinces/';

    private const MUNICIPALITIES = 'psgc.gitlab.io/api/provinces/021500000/cities-municipalities/';

    private const GEOCODING = 'geocoding-api.open-meteo.com/v1/search*';

    private const FORECAST = 'api.open-meteo.com/v1/forecast*';

    private function fakeApis(array $overrides = []): void
    {
        Http::fake(array_merge([
            self::PROVINCES => Http::response([
                ['code' => '021500000', 'name' => 'Cagayan'],
                ['code' => '023100000', 'name' => 'Isabela'],
            ]),
            self::MUNICIPALITIES => Http::response([
                ['code' => '021529000', 'name' => 'Solana'],
                ['code' => '021527000', 'name' => 'City of Tuguegarao'],
            ]),
            self::GEOCODING => Http::response([
                'results' => [
                    ['name' => 'Solana', 'latitude' => 8.62306, 'longitude' => 124.77056, 'admin1' => 'Northern Mindanao', 'admin2' => 'Province of Misamis Oriental'],
                    ['name' => 'Solana', 'latitude' => 17.6528, 'longitude' => 121.691, 'admin1' => 'Cagayan Valley', 'admin2' => 'Province of Cagayan'],
                ],
            ]),
            self::FORECAST => Http::response($this->forecast([10, 20, 15], [0, 0.2, 0])),
        ], $overrides));
    }

    private function forecast(array $probabilities, array $amounts): array
    {
        return [
            'daily' => [
                'time' => ['2026-12-01', '2026-12-02', '2026-12-03'],
                'weather_code' => [1, 3, 61],
                'temperature_2m_max' => [31.2, 30.4, 28.9],
                'temperature_2m_min' => [23.1, 22.8, 22.5],
                'precipitation_sum' => $amounts,
                'precipitation_probability_max' => $probabilities,
            ],
        ];
    }

    public function test_home_page_lists_region_ii_provinces_from_psgc(): void
    {
        $this->fakeApis();

        $this->get('/')
            ->assertOk()
            ->assertSee('Cagayan')
            ->assertSee('Isabela');
    }

    public function test_dry_forecast_tells_the_farmer_to_water(): void
    {
        $this->fakeApis();

        $this->get('/?province=021500000&municipality=021529000')
            ->assertOk()
            ->assertSee('Water your crops.')
            ->assertSee('Solana, Cagayan');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.open-meteo.com/v1/forecast')
            && $request['latitude'] == 17.6528
            && $request['longitude'] == 121.691
            && $request['timezone'] === 'Asia/Manila');
    }

    public function test_rainy_forecast_tells_the_farmer_not_to_water(): void
    {
        $this->fakeApis([
            self::FORECAST => Http::response($this->forecast([20, 85, 40], [0, 12.5, 0.4])),
        ]);

        $this->get('/?province=021500000&municipality=021529000')
            ->assertOk()
            ->assertSee('Rain expected. No watering needed.')
            ->assertSee('Wednesday, Dec 2');
    }

    public function test_failed_psgc_api_shows_a_friendly_message(): void
    {
        $this->fakeApis([
            self::PROVINCES => Http::response(null, 500),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('The PSGC location service is unavailable right now.');
    }

    public function test_failed_forecast_api_shows_a_friendly_message(): void
    {
        $this->fakeApis([
            self::FORECAST => Http::response(null, 503),
        ]);

        $this->get('/?province=021500000&municipality=021529000')
            ->assertOk()
            ->assertSee('The Open-Meteo forecast service is unavailable right now.')
            ->assertDontSee('Water your crops.');
    }

    public function test_place_the_geocoder_cannot_find_shows_a_friendly_message(): void
    {
        $this->fakeApis([
            self::GEOCODING => Http::response(['generationtime_ms' => 0.5]),
        ]);

        $this->get('/?province=021500000&municipality=021529000')
            ->assertOk()
            ->assertSee('We could not find that place on the weather map.');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.open-meteo.com/v1/forecast'));
    }

    public function test_codes_that_are_not_in_the_psgc_list_are_rejected(): void
    {
        $this->fakeApis();

        $this->get('/?province=130000000&municipality=021529000')
            ->assertOk()
            ->assertSee('Please choose a province from the list.');

        $this->get('/?province=021500000&municipality=999999999')
            ->assertOk()
            ->assertSee('Please choose a city or municipality from the list.');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'open-meteo.com'));
    }

    public function test_api_answers_are_cached(): void
    {
        $this->fakeApis();

        $this->get('/?province=021500000&municipality=021529000')->assertOk();
        $this->get('/?province=021500000&municipality=021529000')->assertOk();

        Http::assertSentCount(4);
    }

    public function test_saved_location_gets_a_rain_alert_from_the_daily_check(): void
    {
        $this->fakeApis([
            self::FORECAST => Http::response($this->forecast([90, 70, 30], [20, 6, 0])),
        ]);

        $this->post('/locations', ['province' => '021500000', 'municipality' => '021529000'])
            ->assertRedirect();

        $this->assertDatabaseHas('locations', ['municipality_code' => '021529000', 'municipality_name' => 'Solana']);

        $this->artisan('rainwise:check')->assertSuccessful();

        $this->assertSame(1, Advisory::where('rain_expected', true)->count());

        $this->get('/notifications')
            ->assertOk()
            ->assertSee('Solana, Cagayan')
            ->assertSee('Rain expected. No watering needed.');
    }

    public function test_api_endpoint_returns_the_advisory_as_json(): void
    {
        $this->fakeApis([
            self::FORECAST => Http::response($this->forecast([80, 10, 10], [8, 0, 0])),
        ]);

        $this->getJson('/api/advisory?province=021500000&municipality=021529000')
            ->assertOk()
            ->assertJsonPath('rain_expected', true)
            ->assertJsonPath('message', 'Rain expected. No watering needed.')
            ->assertJsonPath('place.municipality_name', 'Solana')
            ->assertJsonCount(3, 'days');
    }

    public function test_api_endpoint_returns_503_when_open_meteo_fails(): void
    {
        $this->fakeApis([
            self::GEOCODING => Http::response(null, 500),
        ]);

        $this->getJson('/api/advisory?province=021500000&municipality=021529000')
            ->assertStatus(503)
            ->assertJsonPath('message', 'The Open-Meteo geocoding service is unavailable right now. Please try again in a few minutes.');
    }

    public function test_removing_a_saved_location_deletes_its_alerts(): void
    {
        $location = Location::create([
            'province_code' => '021500000',
            'province_name' => 'Cagayan',
            'municipality_code' => '021529000',
            'municipality_name' => 'Solana',
            'latitude' => 17.6528,
            'longitude' => 121.691,
        ]);

        $location->advisories()->create(['rain_expected' => true, 'message' => 'Rain expected. No watering needed.', 'forecast' => []]);

        $this->delete('/locations/'.$location->id)->assertRedirect('/');

        $this->assertDatabaseCount('locations', 0);
        $this->assertDatabaseCount('advisories', 0);
    }
}
