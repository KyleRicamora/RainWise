@extends('layouts.app')

@section('title', 'Advisory')

@section('hero')
    <p class="text-sm font-medium uppercase tracking-widest text-blue-300">Region II &middot; Cagayan Valley</p>
    <h1 class="mt-2 max-w-2xl text-3xl font-bold tracking-tight sm:text-4xl">Should you water your crops today?</h1>
    <p class="mt-3 max-w-2xl text-blue-100">RainWise checks the next 3 days of weather for your town and tells you whether to water now or wait for the rain.</p>
@endsection

@section('content')
    @if ($error || $errors->any())
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-white p-4 text-sm text-red-700 shadow-lg shadow-red-900/5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100 font-bold text-red-600">!</span>
            <span class="pt-1.5">{{ $error ?? $errors->first() }}</span>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <aside class="space-y-6 lg:sticky lg:top-6 lg:self-start">
            <div class="rounded-2xl bg-white p-6 shadow-lg shadow-blue-900/5 ring-1 ring-slate-100">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900">Select your location</h2>
                        <p class="text-xs text-slate-500">Choose a province, then your town</p>
                    </div>
                </div>

                <form id="check-form" method="GET" action="{{ route('home') }}" class="mt-6 space-y-4">
                    <label class="block">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Province</span>
                        <select id="province" name="province" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
                            <option value="">Choose province</option>
                            @foreach ($provinces as $province)
                                <option value="{{ $province['code'] }}" @selected(request('province', $place['province_code'] ?? null) === $province['code'])>{{ $province['name'] }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">City / Municipality</span>
                        <select id="municipality" name="municipality" required disabled data-selected="{{ request('municipality', $place['municipality_code'] ?? '') }}" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-60">
                            <option value="">Choose city or municipality</option>
                        </select>
                    </label>

                    <button id="check-button" type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-700/25 transition hover:bg-blue-800 disabled:cursor-wait disabled:opacity-70">
                        <svg id="check-spinner" class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
                        <span id="check-label">Check Forecast</span>
                    </button>
                </form>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-lg shadow-blue-900/5 ring-1 ring-slate-100">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold text-slate-900">Saved locations</h2>
                        <p class="text-xs text-slate-500">Checked every day at 6:00 AM</p>
                    </div>
                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $locations->count() }}</span>
                </div>

                @if ($locations->isEmpty())
                    <div class="mt-5 rounded-xl border border-dashed border-slate-200 p-5 text-center">
                        <p class="text-sm text-slate-500">No saved locations yet.</p>
                        <p class="mt-1 text-xs text-slate-400">Check a forecast, then save the town to get daily rain alerts.</p>
                    </div>
                @else
                    <ul class="mt-4 space-y-2">
                        @foreach ($locations as $location)
                            @php
                                $latest = $location->latestAdvisory;
                            @endphp
                            <li class="group flex items-center gap-3 rounded-xl p-2 transition hover:bg-slate-50 {{ ($place['municipality_code'] ?? null) === $location->municipality_code ? 'bg-blue-50 ring-1 ring-blue-200' : '' }}">
                                <a href="{{ route('home', ['location' => $location->id]) }}" class="flex min-w-0 flex-1 items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold {{ $latest && $latest->rain_expected ? 'bg-indigo-100 text-indigo-700' : 'bg-blue-100 text-blue-700' }}">{{ mb_strtoupper(mb_substr(preg_replace('/^City of\s+/i', '', $location->municipality_name), 0, 1)) }}</span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold text-slate-800 group-hover:text-blue-700">{{ $location->municipality_name }}</span>
                                        <span class="block truncate text-xs text-slate-500">{{ $location->province_name }}</span>
                                    </span>
                                </a>
                                @if ($latest)
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $latest->rain_expected ? 'bg-indigo-100 text-indigo-700' : 'bg-blue-100 text-blue-700' }}">{{ $latest->rain_expected ? 'Rain' : 'Water' }}</span>
                                @endif
                                <form method="POST" action="{{ route('locations.destroy', $location) }}" onsubmit="return confirm('Remove this saved location?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-300 transition hover:bg-red-50 hover:text-red-600" aria-label="Remove {{ $location->municipality_name }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-4 w-4" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </aside>

        <section class="space-y-6 lg:col-span-2">
            @if ($result)
                @php
                    $rain = $result['rain_expected'];
                    $highest = collect($result['days'])->max('probability');
                    $total = round(collect($result['days'])->sum('amount'), 1);
                    $rainCount = count($result['rain_days']);
                @endphp

                <div class="relative overflow-hidden rounded-2xl p-6 text-white shadow-xl sm:p-8 {{ $rain ? 'bg-linear-to-br from-indigo-700 via-blue-800 to-slate-900 shadow-indigo-900/20' : 'bg-linear-to-br from-blue-500 via-blue-600 to-blue-800 shadow-blue-900/20' }}">
                    <div class="pointer-events-none absolute -right-8 -top-8 h-48 w-48 rounded-full bg-white/10"></div>
                    <div class="pointer-events-none absolute -bottom-16 right-24 h-40 w-40 rounded-full bg-white/5"></div>

                    <div class="relative flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="flex items-center gap-1.5 text-sm font-medium text-blue-100">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true"><path d="M12 2a7.5 7.5 0 0 0-7.5 7.5c0 5.6 6.6 11.7 6.9 12a.9.9 0 0 0 1.2 0c.3-.3 6.9-6.4 6.9-12A7.5 7.5 0 0 0 12 2zm0 10a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z" /></svg>
                                <span>{{ $place['municipality_name'] }}, {{ $place['province_name'] }}</span>
                            </p>
                            <p class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">{{ $result['message'] }}</p>
                            <p class="mt-3 max-w-xl text-sm leading-relaxed text-blue-100">
                                @if ($rain)
                                    Rain is likely on {{ collect($result['rain_days'])->map(fn ($date) => \Illuminate\Support\Carbon::parse($date)->format('l, M j'))->join(', ', ' and ') }}. Hold off on watering to avoid overwatering and save water.
                                @else
                                    No significant rain is forecast for the next {{ count($result['days']) }} days. Water your crops as usual.
                                @endif
                            </p>
                        </div>

                        <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/20">
                            @include('partials.weather-icon', ['code' => $rain ? 61 : 0, 'class' => 'h-12 w-12'])
                        </span>
                    </div>

                    <dl class="relative mt-8 grid grid-cols-3 gap-3">
                        <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/15">
                            <dt class="text-[11px] uppercase tracking-wide text-blue-200">Highest rain chance</dt>
                            <dd class="mt-1 text-xl font-bold">{{ $highest }}%</dd>
                        </div>
                        <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/15">
                            <dt class="text-[11px] uppercase tracking-wide text-blue-200">Total rainfall</dt>
                            <dd class="mt-1 text-xl font-bold">{{ $total }} mm</dd>
                        </div>
                        <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/15">
                            <dt class="text-[11px] uppercase tracking-wide text-blue-200">Rainy days</dt>
                            <dd class="mt-1 text-xl font-bold">{{ $rainCount }} of {{ count($result['days']) }}</dd>
                        </div>
                    </dl>

                    <div class="relative mt-6">
                        @if (! $savedId)
                            <form method="POST" action="{{ route('locations.store') }}">
                                @csrf
                                <input type="hidden" name="province" value="{{ $place['province_code'] }}">
                                <input type="hidden" name="municipality" value="{{ $place['municipality_code'] }}">
                                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-blue-800 shadow-sm transition hover:bg-blue-50">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                                    Save location for daily alerts
                                </button>
                            </form>
                        @else
                            <span class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-3 py-2 text-xs font-semibold ring-1 ring-white/20">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg>
                                Saved location &middot; daily alerts on
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">3-day forecast</h2>
                    <div class="grid gap-4 sm:grid-cols-3">
                        @foreach ($result['days'] as $index => $day)
                            @php
                                $date = \Illuminate\Support\Carbon::parse($day['date']);
                            @endphp
                            <div class="rounded-2xl bg-white p-5 shadow-lg shadow-blue-900/5 ring-1 transition hover:-translate-y-0.5 {{ $day['rain'] ? 'ring-indigo-200' : 'ring-slate-100' }}">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $index === 0 ? 'Today' : ($index === 1 ? 'Tomorrow' : $date->format('l')) }}</p>
                                        <p class="text-xs text-slate-500">{{ $date->format('D, M j') }}</p>
                                    </div>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $day['rain'] ? 'bg-indigo-100 text-indigo-700' : 'bg-blue-50 text-blue-700' }}">{{ $day['rain'] ? 'Rain' : 'Dry' }}</span>
                                </div>

                                <div class="mt-4 flex items-center gap-3">
                                    <span class="{{ $day['rain'] ? 'text-indigo-600' : 'text-blue-500' }}">
                                        @include('partials.weather-icon', ['code' => $day['code'], 'class' => 'h-11 w-11'])
                                    </span>
                                    <div>
                                        <p class="text-2xl font-bold text-slate-900">{{ $day['max'] }}&deg;<span class="text-base font-medium text-slate-400"> / {{ $day['min'] }}&deg;</span></p>
                                        <p class="text-sm text-slate-600">{{ $day['condition'] }}</p>
                                    </div>
                                </div>

                                <div class="mt-5 space-y-3 border-t border-slate-100 pt-4">
                                    <div>
                                        <div class="flex justify-between text-xs text-slate-500">
                                            <span>Chance of rain</span>
                                            <span class="font-semibold text-slate-800">{{ $day['probability'] }}%</span>
                                        </div>
                                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-2 rounded-full {{ $day['rain'] ? 'bg-indigo-500' : 'bg-blue-400' }}" style="width: {{ $day['probability'] }}%"></div>
                                        </div>
                                    </div>
                                    <div class="flex justify-between text-xs text-slate-500">
                                        <span>Expected rainfall</span>
                                        <span class="font-semibold text-slate-800">{{ $day['amount'] }} mm</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-start gap-3 rounded-2xl bg-blue-50 p-4 text-xs text-blue-900 ring-1 ring-blue-100">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-200 font-bold text-blue-800">i</span>
                    <p class="pt-1">A day counts as rainy when the chance of rain is at least {{ config('rainwise.rain_probability') }}% and at least {{ config('rainwise.rain_amount') }} mm of rain is forecast. RainWise does not measure soil moisture, so check your field too.</p>
                </div>
            @else
                <div class="rounded-2xl bg-white p-6 shadow-lg shadow-blue-900/5 ring-1 ring-slate-100 sm:p-8">
                    <h2 class="text-xl font-bold text-slate-900">How RainWise works</h2>
                    <p class="mt-1 text-sm text-slate-500">Four quick steps from your town to a clear answer.</p>

                    <ol class="mt-6 grid gap-4 sm:grid-cols-2">
                        @php
                            $steps = [
                                ['Select your location', 'Choose your province and city or municipality in Region II.', 'M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z'],
                                ['Retrieve the forecast', 'RainWise gets the 3-day forecast from Open-Meteo.', 'M7 18h10.5a3.5 3.5 0 0 0 .3-7 5 5 0 0 0-9.6 1A3 3 0 0 0 7 18z'],
                                ['Analyze the next 3 days', 'The chance of rain and expected rainfall are checked for each day.', 'M4 19h16M7 15v-4M12 15V6M17 15v-7'],
                                ['Get your advice', 'Water your crops, or wait because rain is on the way.', 'M12 2.5c-1.6 2.1-6.5 7.7-6.5 11.5a6.5 6.5 0 0 0 13 0c0-3.8-4.9-9.4-6.5-11.5z'],
                            ];
                        @endphp
                        @foreach ($steps as $i => $step)
                            @php
                                [$title, $text, $icon] = $step;
                            @endphp
                            <li class="flex gap-4 rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-700 text-white shadow-md shadow-blue-700/30">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="{{ $icon }}" /></svg>
                                </span>
                                <div>
                                    <p class="text-xs font-bold text-blue-600">STEP {{ $i + 1 }}</p>
                                    <p class="font-semibold text-slate-900">{{ $title }}</p>
                                    <p class="mt-0.5 text-sm text-slate-600">{{ $text }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="flex items-center gap-4 rounded-2xl bg-linear-to-br from-blue-500 to-blue-700 p-5 text-white shadow-lg shadow-blue-900/10">
                        @include('partials.weather-icon', ['code' => 0, 'class' => 'h-10 w-10 shrink-0'])
                        <div>
                            <p class="text-xs uppercase tracking-wide text-blue-100">No rain coming</p>
                            <p class="text-lg font-bold">Water now</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4 rounded-2xl bg-linear-to-br from-indigo-700 to-slate-900 p-5 text-white shadow-lg shadow-indigo-900/10">
                        @include('partials.weather-icon', ['code' => 61, 'class' => 'h-10 w-10 shrink-0'])
                        <div>
                            <p class="text-xs uppercase tracking-wide text-indigo-200">Rain in the next 3 days</p>
                            <p class="text-lg font-bold">Wait for the rain</p>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        const province = document.getElementById('province');
        const municipality = document.getElementById('municipality');
        const form = document.getElementById('check-form');
        const button = document.getElementById('check-button');
        const baseUrl = @json(url('/provinces'));

        async function loadMunicipalities() {
            municipality.innerHTML = '<option value="">Choose city or municipality</option>';
            municipality.disabled = true;

            if (!province.value) {
                return;
            }

            municipality.innerHTML = '<option value="">Loading towns...</option>';

            try {
                const response = await fetch(`${baseUrl}/${province.value}/municipalities`);

                if (!response.ok) {
                    throw new Error();
                }

                const items = await response.json();
                municipality.innerHTML = '<option value="">Choose city or municipality</option>';

                items.forEach((item) => {
                    const option = new Option(item.name, item.code);
                    option.selected = item.code === municipality.dataset.selected;
                    municipality.add(option);
                });

                municipality.disabled = false;
            } catch (e) {
                municipality.innerHTML = '<option value="">Could not load towns. Try again.</option>';
            }
        }

        province.addEventListener('change', () => {
            municipality.dataset.selected = '';
            loadMunicipalities();
        });

        form.addEventListener('submit', () => {
            button.disabled = true;
            document.getElementById('check-spinner').classList.remove('hidden');
            document.getElementById('check-label').textContent = 'Checking forecast...';
        });

        window.addEventListener('pageshow', () => {
            button.disabled = false;
            document.getElementById('check-spinner').classList.add('hidden');
            document.getElementById('check-label').textContent = 'Check Forecast';
        });

        loadMunicipalities();
    </script>
@endpush
