@extends('layouts.app')

@section('title', 'Alerts')

@section('hero')
    <p class="text-sm font-medium uppercase tracking-widest text-blue-300">Notifications</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Rain Alerts</h1>
    <p class="mt-3 max-w-2xl text-blue-100">Alerts for your saved locations whenever rain is expected in the next 3 days.</p>
@endsection

@section('content')
    <div class="rounded-2xl bg-white shadow-lg shadow-blue-900/5 ring-1 ring-slate-100">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-6">
            <div>
                <h2 class="font-semibold text-slate-900">All alerts</h2>
                <p class="text-xs text-slate-500">{{ $alerts->total() }} {{ \Illuminate\Support\Str::plural('alert', $alerts->total()) }}</p>
            </div>

            @if ($alerts->contains(fn ($alert) => is_null($alert->read_at)))
                <form method="POST" action="{{ route('notifications.read') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-700/25 transition hover:bg-blue-800">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg>
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>

        @if ($alerts->isEmpty())
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-blue-500">
                    @include('partials.weather-icon', ['code' => 3, 'class' => 'h-9 w-9'])
                </span>
                <p class="mt-4 font-semibold text-slate-900">No rain alerts yet</p>
                <p class="mt-1 max-w-sm text-sm text-slate-500">Save a location from the Advisory page. RainWise checks it every morning and lists an alert here when rain is coming.</p>
                <a href="{{ route('home') }}" class="mt-5 rounded-xl bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100">Go to Advisory</a>
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($alerts as $alert)
                    @php
                        $new = is_null($alert->read_at);
                    @endphp
                    <li class="flex flex-col gap-4 p-6 transition hover:bg-slate-50/70 sm:flex-row sm:items-start {{ $new ? 'bg-blue-50/40' : '' }}">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $new ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'bg-indigo-50 text-indigo-500' }}">
                            @include('partials.weather-icon', ['code' => 61, 'class' => 'h-7 w-7'])
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold text-slate-900">{{ $alert->location->municipality_name }}, {{ $alert->location->province_name }}</p>
                                @if ($new)
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">NEW</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-sm font-medium text-indigo-700">{{ $alert->message }}</p>

                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach (collect($alert->forecast)->where('rain', true) as $day)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white px-2.5 py-1 text-xs text-slate-600 ring-1 ring-slate-200">
                                        <span class="font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('D, M j') }}</span>
                                        <span>{{ $day['probability'] }}% &middot; {{ $day['amount'] }} mm</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
                            <p class="text-xs text-slate-400">{{ $alert->created_at->timezone(config('rainwise.timezone'))->format('M j, Y g:i A') }}</p>
                            <a href="{{ route('home', ['location' => $alert->location_id]) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-blue-700 hover:text-blue-900">
                                View forecast
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($alerts->hasPages())
                <div class="border-t border-slate-100 p-6">{{ $alerts->links() }}</div>
            @endif
        @endif
    </div>
@endsection
