<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ApiUnavailable;
use App\Services\Psgc;
use App\Services\RainAdvisor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdvisoryController extends Controller
{
    public function show(Request $request, Psgc $psgc, RainAdvisor $advisor)
    {
        try {
            $validator = Validator::make($request->only(['province', 'municipality']), $this->placeRules($request, $psgc), $this->placeMessages());

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
            }

            $data = $validator->validated();
            $place = $advisor->place($data['province'], $data['municipality']);

            if (! $place) {
                return response()->json(['message' => 'We could not find that place on the weather map.'], 404);
            }

            $result = $advisor->advise($place['latitude'], $place['longitude']);
        } catch (ApiUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'place' => $place,
            'rain_expected' => $result['rain_expected'],
            'message' => $result['message'],
            'rain_days' => $result['rain_days'],
            'days' => $result['days'],
        ]);
    }
}
