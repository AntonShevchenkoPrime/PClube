@props(['name'])
<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('vr') <path d="M3 8h18v7a2 2 0 0 1-2 2h-4l-3-3-3 3H5a2 2 0 0 1-2-2V8Z"/><path d="M7 12h2m6 0h2"/> @break
        @case('card') <rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18m-14 5h4"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('bell') <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/> @break
        @case('edit') <path d="m13.5 6.5 4 4M4 20l4.8-1 11-11a2.8 2.8 0 0 0-4-4l-11 11L4 20Z"/> @break
        @case('close') <path d="m6 6 12 12M18 6 6 18"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('halls') <rect x="3" y="4" width="18" height="13" rx="2"/><path d="M12 17v4m-5 0h10"/> @break
        @case('bookings') <rect x="3" y="6" width="18" height="15" rx="2"/><path d="M7 3v6m10-6v6M3 11h18"/> @break
        @case('users') <circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/> @break
        @case('history') <path d="M3 12h5l3-7 4 14 2-7h4"/> @break
        @case('statistics') <path d="M3 20h18M7 17v-6m5 6V5m5 12V9"/> @break
        @case('system') <path d="m12 3 8 3v5c0 5-4 8-8 10-4-2-8-5-8-10V6l8-3Z"/><path d="m8 12 3 3 5-6"/> @break
        @case('bot') <rect x="4" y="7" width="16" height="13" rx="3"/><path d="M12 4v3m-4 6h.01m8 0h.01m-7 4h6"/> @break
        @case('games') <path d="M7 7h10a4 4 0 0 1 4 3l1 5a2 2 0 0 1-3 2l-4-3H9l-4 3a2 2 0 0 1-3-2l1-5a4 4 0 0 1 4-3Z"/><path d="M8 9v4m-2-2h4m5 0h.01m3 0h.01"/> @break
        @case('operations') <path d="M5 8h14m-4-4 4 4-4 4M19 16H5m4-4-4 4 4 4"/> @break
        @default <rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>
    @endswitch
</svg>
