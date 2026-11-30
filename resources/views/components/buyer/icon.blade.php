@props(['name', 'size' => 20])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>
@switch($name)
    @case('search')
        <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
        @break
    @case('user')
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
        @break
    @case('cart')
        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        @break
    @case('bell')
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        @break
    @case('arrow')
        <path d="M5 12h14M12 5l7 7-7 7"/>
        @break
    @case('check')
        <path d="M20 6L9 17l-5-5"/>
        @break
    @case('x')
        <path d="M18 6L6 18M6 6l12 12"/>
        @break
    @case('truck')
        <path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
        @break
    @case('box')
        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.27 6.96L12 12.01l8.73-5.05M12 22.08V12"/>
        @break
    @case('star')
        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="currentColor" stroke="none"/>
        @break
    @case('sack')
        <path d="M8 3h8M8 3c-.5 2-3 3-3 6v9a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3V9c0-3-2.5-4-3-6"/><path d="M9 13h6M9 16h4"/>
        @break
    @case('egrek')
        <path d="M4 21L16 7"/><path d="M16 7c1-3 4-4 6-3-1 3-3 5-6 5"/><path d="M13 10l2 2"/>
        @break
    @case('sprayer')
        <rect x="6" y="9" width="11" height="12" rx="3"/><path d="M10 9V6h5l3 3"/><path d="M18 9v6"/><path d="M9 14h5"/>
        @break
    @case('helmet')
        <path d="M3 16a9 9 0 0 1 18 0z"/><path d="M2 16h20M12 7v4"/>
        @break
    @case('calc')
        <rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01M16 18h.01"/>
        @break
    @case('store')
        <path d="M3 9l1.5-5h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v8h14v-8"/><path d="M10 20v-4h4v4"/>
        @break
    @case('shield')
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>
        @break
    @case('chat')
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        @break
    @case('filter')
        <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>
        @break
    @case('leaf')
        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
        @break
@endswitch
</svg>
