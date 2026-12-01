<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\ApiUnavailable;
use App\Services\Psgc;
use App\Services\RainAdvisor;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function store(Request $request, Psgc $psgc, RainAdvisor $advisor)
    {
        try {
            $data = $request->validate($this->placeRules($request, $psgc), $this->placeMessages());
            $place = $advisor->place($data['province'], $data['municipality']);
        } catch (ApiUnavailable $e) {
            return redirect()->route('home')->with('error', $e->getMessage());
        }

        if (! $place) {
            return redirect()->route('home')->with('error', 'We could not find that place on the weather map. Please choose a nearby city or municipality.');
        }

        $location = Location::firstOrCreate(['municipality_code' => $place['municipality_code']], $place);

        return redirect()->route('home', ['location' => $location->id])->with('status', 'Location saved. RainWise will check it every morning.');
    }

    public function destroy(Location $location)
    {
        $location->delete();

        return redirect()->route('home')->with('status', 'Location removed.');
    }
}
