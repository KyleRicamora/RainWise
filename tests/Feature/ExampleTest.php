<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_shows_the_api_credits(): void
    {
        Http::fake([
            'psgc.gitlab.io/api/regions/020000000/provinces/' => Http::response([
                ['code' => '021500000', 'name' => 'Cagayan'],
            ]),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Weather data by Open-Meteo.com (CC BY 4.0)')
            ->assertSeeText('PSGC API');
    }
}
