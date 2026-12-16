{{-- A device icon by type: desktop, phone, tablet, tv, console, wearable, bot or unknown. --}}
<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($type)
        @case('phone')
            <rect x="6" y="2.5" width="8" height="15" rx="1.75"/><path d="M9 15h2"/>
            @break
        @case('tablet')
            <rect x="4" y="2.5" width="12" height="15" rx="1.75"/><path d="M9 15h2"/>
            @break
        @case('tv')
            <rect x="2.5" y="4" width="15" height="10" rx="1.5"/><path d="M7 17h6M10 14v3"/>
            @break
        @case('console')
            <path d="M6.5 6.5h7a4 4 0 0 1 3.9 4.9l-.6 2.6a2 2 0 0 1-3.4.9L12 13.5H8l-1.4 1.4a2 2 0 0 1-3.4-.9l-.6-2.6a4 4 0 0 1 3.9-4.9Z"/><path d="M7 9.5v2M6 10.5h2M13 10h.01M14.5 11.5h.01"/>
            @break
        @case('wearable')
            <rect x="5.5" y="5.5" width="9" height="9" rx="2.25"/><path d="M7.5 5.5 8 2.5h4l.5 3M7.5 14.5l.5 3h4l.5-3M10 8.5V10l1 1"/>
            @break
        @case('bot')
            <rect x="4" y="6.5" width="12" height="9.5" rx="2"/><path d="M10 6.5V4M8 4h4M7.5 11h.01M12.5 11h.01M8 13.5h4"/>
            @break
        @case('desktop')
            <rect x="2.5" y="3.5" width="15" height="10" rx="1.5"/><path d="M7 17h6M10 13.5V17"/>
            @break
        @default
            <circle cx="10" cy="10" r="7.25"/><path d="M2.75 10h14.5M10 2.75c2 2.1 3 4.5 3 7.25s-1 5.15-3 7.25c-2-2.1-3-4.5-3-7.25s1-5.15 3-7.25Z"/>
    @endswitch
</svg>
