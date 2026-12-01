<?php

namespace App\Http\Controllers;

use App\Services\Psgc;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

abstract class Controller
{
    protected function placeRules(Request $request, Psgc $psgc): array
    {
        $provinces = array_column($psgc->provinces(), 'code');
        $province = $request->input('province');
        $municipalities = is_string($province) && in_array($province, $provinces, true)
            ? array_column($psgc->municipalities($province), 'code')
            : [];

        return [
            'province' => ['required', 'string', Rule::in($provinces)],
            'municipality' => ['required', 'string', Rule::in($municipalities)],
        ];
    }

    protected function placeMessages(): array
    {
        return [
            'province.required' => 'Please choose a province.',
            'province.in' => 'Please choose a province from the list.',
            'municipality.required' => 'Please choose a city or municipality.',
            'municipality.in' => 'Please choose a city or municipality from the list.',
        ];
    }
}
