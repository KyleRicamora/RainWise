<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'RainWise') | Smart Weather Advisory</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    @php
        $unread = \App\Models\Advisory::where('rain_expected', true)->whereNull('read_at')->count();
    @endphp

    <div class="bg-linear-to-br from-blue-950 via-blue-900 to-blue-700 pb-24">
        <header class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-5">
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-white">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-6 w-6 text-blue-200" aria-hidden="true">
                        <path d="M12 2.5c-.3 0-.6.2-.8.4C9.6 5 5.5 10.2 5.5 14a6.5 6.5 0 0 0 13 0c0-3.8-4.1-9-5.7-11.1-.2-.2-.5-.4-.8-.4z" />
                    </svg>
                </span>
                <span class="leading-tight">
                    <span class="block text-xl font-bold tracking-tight">RainWise</span>
                    <span class="block text-xs text-blue-200">Smart Weather Advisory</span>
                </span>
            </a>

            <nav class="flex items-center gap-1 rounded-xl bg-white/10 p-1 text-sm font-medium ring-1 ring-white/15">
                <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 transition {{ request()->routeIs('home') ? 'bg-white text-blue-900 shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white' }}">Advisory</a>
                <a href="{{ route('notifications') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 transition {{ request()->routeIs('notifications') ? 'bg-white text-blue-900 shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white' }}">
                    <span>Alerts</span>
                    @if ($unread > 0)
                        <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 text-xs font-bold text-blue-950">{{ $unread }}</span>
                    @endif
                </a>
            </nav>
        </header>

        <div class="mx-auto max-w-6xl px-4 pt-6 text-white">
            @yield('hero')
        </div>
    </div>

    <main class="mx-auto -mt-16 max-w-6xl px-4 pb-12">
        @if (session('status'))
            <div id="flash" class="mb-6 flex items-center justify-between gap-4 rounded-2xl border border-blue-100 bg-white p-4 text-sm text-blue-900 shadow-lg shadow-blue-900/5">
                <span class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-blue-700">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg>
                    </span>
                    {{ session('status') }}
                </span>
                <button type="button" onclick="document.getElementById('flash').remove()" class="text-blue-400 hover:text-blue-700" aria-label="Dismiss">&times;</button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <p>Weather data by <a href="https://open-meteo.com/" target="_blank" rel="noopener" class="font-medium text-blue-700 hover:underline">Open-Meteo.com</a> (<a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener" class="font-medium text-blue-700 hover:underline">CC BY 4.0</a>)</p>
                <p>Location data from the <a href="https://psgc.gitlab.io/api/" target="_blank" rel="noopener" class="font-medium text-blue-700 hover:underline">PSGC API</a>, based on the Philippine Standard Geographic Code of the Philippine Statistics Authority.</p>
            </div>
            <p class="text-slate-400">Forecasts can change. Always check your field before deciding.</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
