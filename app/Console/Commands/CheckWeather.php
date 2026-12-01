<?php

namespace App\Console\Commands;

use App\Models\Location;
use App\Services\ApiUnavailable;
use App\Services\RainAdvisor;
use Illuminate\Console\Command;

class CheckWeather extends Command
{
    protected $signature = 'rainwise:check';

    protected $description = 'Check the forecast for every saved location and record watering advisories';

    public function handle(RainAdvisor $advisor): int
    {
        $locations = Location::all();

        if ($locations->isEmpty()) {
            $this->info('No saved locations to check.');

            return self::SUCCESS;
        }

        foreach ($locations as $location) {
            try {
                $result = $advisor->advise($location->latitude, $location->longitude);
                $location->record($result);
                $this->line($location->municipality_name.', '.$location->province_name.': '.$result['message']);
            } catch (ApiUnavailable $e) {
                $this->error($location->municipality_name.': '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
