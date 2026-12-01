<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\ApiUnavailable;
use App\Services\Psgc;
use App\Services\RainAdvisor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdvisoryController extends Controller
{
    public function index(Request $request, Psgc $psgc, RainAdvisor $advisor)
    {
        $provinces = [];
        $place = null;
        $result = null;
        $error = session('error');

        try {
            $provinces = $psgc->provinces();

            if ($request->has('location')) {
                $validator = Validator::make($request->only('location'), [
                    'location' => ['required', 'integer', 'exists:locations,id'],
                ], [
                    'location.*' => 'That saved location no longer exists.',
                ]);

                if ($validator->fails()) {
                    $error = $validator->errors()->first();
                } else {
                    $location = Location::find($validator->validated()['location']);
                    $place = $location->only(['province_code', 'province_name', 'municipality_code', 'municipality_name']);
                    $result = $advisor->advise($location->latitude, $location->longitude);
                    $location->record($result);
                }
            } elseif ($request->hasAny(['province', 'municipality'])) {
                $validator = Validator::make($request->only(['province', 'municipality']), $this->placeRules($request, $psgc), $this->placeMessages());

                if ($validator->fails()) {
                    $error = $validator->errors()->first();
                } else {
                    $data = $validator->validated();
                    $place = $advisor->place($data['province'], $data['municipality']);

                    if ($place) {
                        $result = $advisor->advise($place['latitude'], $place['longitude']);
                    } else {
                        $error = 'We could not find that place on the weather map. Please choose a nearby city or municipality.';
                    }
                }
            }
        } catch (ApiUnavailable $e) {
            $error = $e->getMessage();
            $result = null;
        }

        return view('home', [
            'provinces' => $provinces,
            'locations' => Location::with('latestAdvisory')->orderBy('municipality_name')->get(),
            'place' => $result ? $place : null,
            'result' => $result,
            'error' => $error,
            'savedId' => $result ? Location::where('municipality_code', $place['municipality_code'])->value('id') : null,
        ]);
    }

    public function municipalities(string $code, Psgc $psgc)
    {
        try {
            if (! $psgc->province($code)) {
                return response()->json(['message' => 'Please choose a province from the list.'], 404);
            }

            return response()->json($psgc->municipalities($code));
        } catch (ApiUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }
}
