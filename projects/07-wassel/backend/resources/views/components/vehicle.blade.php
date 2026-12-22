@props(['type' => 'motorcycle'])
{{-- Side view, facing the reading direction. --}}
<svg viewBox="0 0 30 22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
    @if (app()->getLocale() !== 'ar') style="transform: scaleX(-1)" @endif>
    @switch($type)
        @case('car')
            <path d="M5.4 16.5H3a1 1 0 0 1-1-1v-3.2a2 2 0 0 1 1.5-1.9l4-1L10.6 5a2 2 0 0 1 1.7-1H21a2 2 0 0 1 1.9 1.3l1.6 4.2 2 .7a2 2 0 0 1 1.3 1.9v3.4a1 1 0 0 1-1 1h-1.4M11 16.5h8M15.5 4v5.4M7.5 9.4h17"/><circle cx="8.2" cy="16.8" r="2.6"/><circle cx="21.8" cy="16.8" r="2.6"/>
            @break
        @case('bicycle')
            <circle cx="6.5" cy="15.5" r="4.6"/><circle cx="23.5" cy="15.5" r="4.6"/><path d="M6.5 15.5 9.6 5.5H7.4M10.4 8.2h8.8M10.4 8.2l5.4 7.3h7.7L19.2 8.2l-3.4 7.3M19.2 8.2l-.8-2.7M16.6 5.5h3.6"/>
            @break
        @case('tuktuk')
            <path d="M12.5 16.5h7M2.5 14.5l3-9.5h7v11.5h-2.7M12.5 9.5h15v7h-2.6"/><circle cx="7" cy="17" r="2.6"/><circle cx="22.2" cy="17" r="2.6"/>
            @break
        @default
            <circle cx="6" cy="16.5" r="3.6"/><circle cx="23.5" cy="16.5" r="3.6"/><path d="M6 16.5 9.5 6H7M9 8.5l3 6h7.9l1.6-4.5h-6.8l-2.3 3M20 7.5V2.8h7v7.2h-5.5"/>
    @endswitch
</svg>
