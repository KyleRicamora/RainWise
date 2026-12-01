@php
    $type = match (true) {
        $code <= 1 => 'sun',
        $code === 2 => 'cloud-sun',
        in_array($code, [45, 48]) => 'fog',
        ($code >= 51 && $code <= 67) || ($code >= 80 && $code <= 82) => 'rain',
        $code >= 95 => 'storm',
        default => 'cloud',
    };
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="{{ $class ?? 'h-10 w-10' }}" aria-hidden="true">
    @if ($type === 'sun')
        <circle cx="12" cy="12" r="4.5" />
        <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
    @elseif ($type === 'cloud-sun')
        <path d="M8 3v1.5M3.8 4.8l1 1M2 9h1.5M12.2 4.8l-1 1" />
        <path d="M5.6 11.5A3.5 3.5 0 1 1 11.8 8" />
        <path d="M8 20h9.5a3.5 3.5 0 0 0 .3-7 5 5 0 0 0-9.6 1A3 3 0 0 0 8 20z" />
    @elseif ($type === 'fog')
        <path d="M6 9h9.5a3.5 3.5 0 0 0 .3-7A5 5 0 0 0 6.2 3 3 3 0 0 0 6 9z" transform="translate(1 3)" />
        <path d="M3 16h18M5 19.5h14M8 23h8" />
    @elseif ($type === 'rain')
        <path d="M7 15h10.5a3.5 3.5 0 0 0 .3-7 5 5 0 0 0-9.6 1A3 3 0 0 0 7 15z" />
        <path d="M8 18l-1 3M12 18l-1 3M16 18l-1 3" />
    @elseif ($type === 'storm')
        <path d="M7 14h10.5a3.5 3.5 0 0 0 .3-7 5 5 0 0 0-9.6 1A3 3 0 0 0 7 14z" />
        <path d="M12.5 15.5l-2 3.5h3l-2 3.5" />
    @else
        <path d="M7 18h10.5a3.5 3.5 0 0 0 .3-7 5 5 0 0 0-9.6 1A3 3 0 0 0 7 18z" />
    @endif
</svg>
