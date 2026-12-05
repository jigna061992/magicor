@props(['name', 'tone' => 'gold'])

@php
// Filled one-colour icons of the signed-in pages (24x24), after the client's dashboard picture. "!" marks parts cut out of the shape.
$id = 'gi'.\Illuminate\Support\Str::random(8);   // own gradient per icon: the gradient of a hidden icon is not painted for the others
$tones = ['gold' => ['#ffe694', '#f39a1a'], 'violet' => ['#ecd0ff', '#a24dff'], 'pink' => ['#ffc2cf', '#ff3d6e'], 'green' => ['#9dffb0', '#17b84a']];
$shapes = [
    'home' => '<path d="M12 2.5L1.5 11.5h3V21H10v-6h4v6h5.500v-9.500h3z"/>',
    'users' => '<circle cx="8.5" cy="7.5" r="4"/><path d="M1 20c0-4.700 3-7.500 7.500-7.500S16 15.300 16 20z"/><circle cx="17" cy="8.5" r="3"/><path d="M15.800 12.700c4.300-.8 7.200 2 7.200 6.300h-5.200c-.1-2.500-.8-4.700-2-6.300z"/>',
    'user' => '<circle cx="12" cy="7.5" r="4.7"/><path d="M3 21.500c0-5 3.600-8 9-8s9 3 9 8z"/>',
    'user-plus' => '<circle cx="9" cy="7.5" r="4.2"/><path d="M1 20.500c0-4.800 3.200-7.800 8-7.800s8 3 8 7.800z"/><path d="M18.300 4h2.200v2.800h2.800V9h-2.800v2.800h-2.200V9h-2.800V6.800h2.800z"/>',
    'circle' => '<circle cx="12" cy="13" r="7.5" fill="none" stroke="url(#id)" stroke-width="2.6"/><circle cx="12" cy="5" r="4" fill="!"/><circle cx="5" cy="17.500" r="4" fill="!"/><circle cx="19" cy="17.500" r="4" fill="!"/><circle cx="12" cy="4.600" r="3"/><circle cx="4.800" cy="17.600" r="3"/><circle cx="19.200" cy="17.600" r="3"/>',
    'table' => '<rect x="2.5" y="2.500" width="19" height="19" rx="2.500"/><path fill="!" d="M5 8.500h3.700v3H5zM10.200 8.500h3.700v3h-3.700zM15.400 8.500h3.700v3h-3.700zM5 13h3.700v3H5zM10.200 13h3.700v3h-3.700zM15.400 13h3.700v3h-3.700zM5 17.400h14.100V19H5z"/>',
    'share' => '<path d="M6 12l12-6.500M6 12l12 6.500" stroke="url(#id)" stroke-width="2"/><circle cx="6" cy="12" r="3.700"/><circle cx="18" cy="5.500" r="3.500"/><circle cx="18" cy="18.500" r="3.500"/>',
    'chart' => '<rect x="2" y="13" width="4.200" height="8.500" rx="1"/><rect x="7.400" y="9" width="4.200" height="12.500" rx="1"/><rect x="12.800" y="11" width="4.200" height="10.500" rx="1"/><rect x="18.200" y="2.500" width="4.200" height="19" rx="1"/>',
    'pie' => '<path d="M11 3.500V13h9.500A9.500 9.500 0 1111 3.500z"/><path d="M13.500 1.500a9 9 0 019 9h-9z"/>',
    'coins' => '<path d="M1.500 17.500c1.500 1.200 4 1.700 6.500 1.700s5-.5 6.500-1.700V20c0 1.400-2.900 2.500-6.500 2.500S1.500 21.400 1.500 20zM1.500 13c1.500 1.200 4 1.700 6.500 1.700s5-.5 6.500-1.700v2.500C14.500 16.900 11.600 18 8 18s-6.500-1.100-6.500-2.500z"/><ellipse cx="8" cy="10.800" rx="6.500" ry="2.500"/><path d="M10.500 5.200c1.500.9 3.700 1.300 5.900 1.300 2.400 0 4.700-.5 6.100-1.600V7c0 1.400-2.700 2.500-6.100 2.500-.5 0-1 0-1.500-.1-1.100-.7-2.700-1.200-4.400-1.400zM16.200 10.900c2.500 0 4.800-.5 6.300-1.700v2.500c0 1.400-2.700 2.500-6.300 2.500zM16.200 15.600c2.500 0 4.800-.5 6.300-1.700v2.500c0 1.400-2.700 2.500-6.300 2.500z"/><ellipse cx="16.500" cy="3.300" rx="6" ry="2.300"/>',
    'gift' => '<path d="M2 7h20v5H2zM3.500 13.200H11V22H5.500a2 2 0 01-2-2zM13 13.200h7.500V20a2 2 0 01-2 2H13z"/><path fill="none" stroke="url(#id)" stroke-width="2" d="M12 6.500C9 6.500 6.500 5.500 7 3.500c.6-2.300 4.200-1 5 3 .8-4 4.400-5.300 5-3 .5 2-2 3-5 3z"/><path fill="!" d="M11 7h2v5h-2z"/>',
    'crown' => '<path d="M2 6.500l5 4.500 5-8 5 8 5-4.500L19.700 18H4.300zM4.500 19.500h15V22h-15z"/><circle cx="2" cy="5.500" r="1.500"/><circle cx="12" cy="2.500" r="1.500"/><circle cx="22" cy="5.500" r="1.500"/>',
    'bank' => '<path d="M12 1.500L22.500 7v2h-21V7zM3.500 10.500h3V18h-3zM8.200 10.500h3V18h-3zM12.900 10.500h3V18h-3zM17.500 10.500h3V18h-3zM1.500 19.500h21V22h-21z"/>',
    'wallet' => '<path d="M4.500 3H18v3H4.500a1.500 1.500 0 010-3z"/><path d="M2 5.500c.5 1.300 1.500 1.700 2.500 1.700H20a2 2 0 012 2V11h-5a3.500 3.500 0 000 7h5v1.500a2 2 0 01-2 2H4.500A2.500 2.500 0 012 19z"/><path d="M17 12.500h6v4h-6a2 2 0 010-4z"/>',
    'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6.500V12l4 2.500" fill="none" stroke="!" stroke-width="2.200" stroke-linecap="round" stroke-linejoin="round"/>',
    'repeat' => '<g fill="none" stroke="url(#id)" stroke-width="3.200"><path d="M3.500 11A8.600 8.600 0 0118.500 6.500"/><path d="M20.500 13A8.600 8.600 0 015.500 17.500"/></g><path d="M22.500 2v8.500H14zM1.500 22v-8.500H10z"/>',
    'cog' => '<circle cx="12" cy="12" r="6" fill="none" stroke="url(#id)" stroke-width="4.500"/><path d="M12 1.500v4M12 18.500v4M1.500 12h4M18.500 12h4M4.600 4.600l2.800 2.800M16.600 16.600l2.800 2.800M4.600 19.400l2.800-2.800M16.600 7.400l2.800-2.800" stroke="url(#id)" stroke-width="3.800"/>',
    'logout' => '<path d="M3 2.500h10A1.500 1.500 0 0114.500 4v4H12V5H5v14h7v-3h2.500v4a1.500 1.500 0 01-1.500 1.500H3z"/><path d="M16.500 6.500l6 5.500-6 5.500v-4h-8v-3h8z"/>',
    'badge' => '<path d="M12 1l2.800 2.200 3.500-.3 1 3.400 3 1.900-1.300 3.300 1.300 3.300-3 1.900-1 3.400-3.500-.3L12 22l-2.800-2.200-3.500.3-1-3.400-3-1.900L3 11.500 1.700 8.200l3-1.900 1-3.400 3.500.3z"/><path d="M7.800 11.700l3 3 5.400-5.700" fill="none" stroke="!" stroke-width="2.400" stroke-linecap="round" stroke-linejoin="round"/>',
    'rocket' => '<path d="M22 2c-6 0-10.500 2.500-13.500 7.500L4 10l-3 4 5 .5 3.500 3.500.5 5 4-3 .5-4.500C19.500 12.500 22 8 22 2zM2.500 21.500c0-3 1-4.800 3.200-5.200l2 2c-.4 2.200-2.200 3.200-5.200 3.200z"/><circle fill="!" cx="15.500" cy="8.500" r="2.200"/>',
    'lock' => '<path d="M7 10.500V7.500a5 5 0 0110 0v3" fill="none" stroke="url(#id)" stroke-width="2.800"/><rect x="3.500" y="10" width="17" height="12" rx="2.500"/><path fill="!" d="M12 13.200a1.900 1.900 0 011 3.500V19h-2v-2.300a1.900 1.900 0 011-3.500z"/>',
    'check' => '<circle cx="12" cy="12" r="10"/><path d="M7.500 12.300l3.200 3.200 5.800-6.300" fill="none" stroke="!" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"/>',
    'alert' => '<path d="M12 1.800l11 19.700H1z"/><path fill="!" d="M10.700 8.500h2.600l-.4 6.500h-1.800zM10.700 16.500h2.600V19h-2.600z"/>',
    'arrow-down' => '<circle cx="12" cy="12" r="10.500"/><path d="M12 6v11M7.500 12.500L12 17l4.500-4.500" fill="none" stroke="!" stroke-width="2.400" stroke-linecap="round" stroke-linejoin="round"/>',
    'arrow-up' => '<circle cx="12" cy="12" r="10.500"/><path d="M12 18V7M7.500 11.500L12 7l4.500 4.500" fill="none" stroke="!" stroke-width="2.400" stroke-linecap="round" stroke-linejoin="round"/>',
    'bolt' => '<path d="M14.500 1l-11 12.500h6.800L8.500 23l12-13.500h-7.200z"/>',
    'star' => '<path d="M12 1.500l3.200 6.700 7.300.9-5.400 5 1.400 7.200-6.500-3.600-6.500 3.600 1.400-7.200-5.400-5 7.300-.9z"/>',
];
$shape = strtr($shapes[$name] ?? $shapes['star'], ['url(#id)' => "url(#{$id})", '"!"' => '"var(--cut, #1d0b45)"']);
@endphp

<svg {{ $attributes->merge(['class' => 'glow-icon shrink-0']) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="url(#{{ $id }})" aria-hidden="true">
    <defs><linearGradient id="{{ $id }}" x1="0" y1="0" x2="0" y2="24" gradientUnits="userSpaceOnUse"><stop stop-color="{{ $tones[$tone][0] }}" /><stop offset="1" stop-color="{{ $tones[$tone][1] }}" /></linearGradient></defs>
    {!! $shape !!}
</svg>
