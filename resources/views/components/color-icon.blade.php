@props(['name'])

@php
// Filled icons in deep colours on a gold round badge (32x32). Same names as x-icon, which draws the outline icons.
// Each instance has its own gradient ids: a gradient of a hidden icon would not be painted for the others.
$id = 'ci'.\Illuminate\Support\Str::random(8);
$stops = [
    'gold' => ['#ffd23f', '#c26a00'],
    'blue' => ['#2f7bff', '#0a2a9c'],
    'violet' => ['#a02cff', '#430a8f'],
    'green' => ['#1fbf5c', '#045c28'],
    'red' => ['#ff3b4e', '#92071a'],
    'orange' => ['#ff8a1f', '#b23a04'],
    'pink' => ['#f5379a', '#8f0a52'],
    'teal' => ['#10b5c4', '#065466'],
];
$shapes = [
    'users' => '<circle cx="8.5" cy="12" r="3.6" fill="@teal"/><path d="M2 25c0-5 2.8-8 6.5-8s6.5 3 6.5 8z" fill="@teal"/><circle cx="23.5" cy="12" r="3.6" fill="@violet"/><path d="M17 25c0-5 2.8-8 6.5-8s6.5 3 6.5 8z" fill="@violet"/><circle cx="16" cy="10" r="4.8" fill="@blue" stroke="#fff" stroke-width="1.2"/><path d="M7.5 27c0-6.6 3.6-10.4 8.500-10.400S24.500 20.400 24.500 27z" fill="@blue" stroke="#fff" stroke-width="1.2"/>',
    'user-plus' => '<circle cx="13" cy="10" r="5.200" fill="@violet"/><path d="M3.500 27c0-6.800 4-10.600 9.500-10.600S22.500 20.200 22.500 27z" fill="@violet"/><circle cx="23.500" cy="20.500" r="6" fill="@green" stroke="#fff" stroke-width="1.200"/><path d="M23.500 17.500v6M20.500 20.500h6" stroke="#fff" stroke-width="2" stroke-linecap="round"/>',
    'circle' => '<circle cx="16" cy="16" r="9.500" fill="none" stroke="@violet" stroke-width="3.400"/><circle cx="16" cy="16" r="3.800" fill="@gold"/><circle cx="16" cy="6" r="4" fill="@red" stroke="#fff" stroke-width="1.100"/><circle cx="7.300" cy="21" r="4" fill="@blue" stroke="#fff" stroke-width="1.100"/><circle cx="24.700" cy="21" r="4" fill="@green" stroke="#fff" stroke-width="1.100"/>',
    'coins' => '<g stroke="#5a0714" stroke-width="1.3"><path d="M3 22v3c0 1.700 3.400 3 7.500 3s7.500-1.300 7.500-3v-3z" fill="@red"/><path d="M3 17.500v3.500c0 1.700 3.400 3 7.500 3s7.500-1.300 7.500-3v-3.500z" fill="@orange"/><ellipse cx="10.500" cy="17.500" rx="7.500" ry="3" fill="#ffe680"/><circle cx="21" cy="12" r="8.500" fill="@red"/><circle cx="21" cy="12" r="6" fill="#ffe27a"/></g><path d="M21 7.800l1.300 2.700 2.900.4-2.100 2 .5 2.900-2.600-1.400-2.600 1.400.5-2.900-2.100-2 2.900-.4z" fill="#92071a"/>',
    'wallet' => '<path d="M7 9l14-5.500 2.500 6z" fill="@green"/><rect x="3" y="8" width="25" height="20" rx="4" fill="@orange"/><path d="M3 12a4 4 0 004 2h21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4z" fill="#8a2c02"/><path d="M29.500 16.500H22a3.700 3.700 0 000 7.400h7.500z" fill="@gold" stroke="#7a3d00" stroke-width=".8"/><circle cx="22.500" cy="20.200" r="1.500" fill="#7a2400"/>',
    'lock' => '<path d="M10 15v-4a6 6 0 0112 0v4" fill="none" stroke="#5b6478" stroke-width="3.400"/><rect x="5.500" y="13.500" width="21" height="15" rx="3.500" fill="@violet" stroke="#2c0660" stroke-width=".8"/><circle cx="16" cy="19.500" r="2.300" fill="#ffe27a"/><path d="M14.900 20h2.200l.8 5h-3.800z" fill="#ffe27a"/>',
    'home' => '<path d="M18 12h10a1 1 0 011 1v15H18z" fill="@teal"/><rect x="4" y="4" width="15" height="24" rx="1.500" fill="@blue"/><path d="M7 8h3v3H7zM13 8h3v3h-3zM7 13.500h3v3H7zM13 13.500h3v3h-3zM22 16h3.500v2.500H22zM22 21h3.500v2.500H22z" fill="#ffe27a"/><path d="M9 28v-7.500h5V28z" fill="@orange"/><path d="M2.500 28h27" stroke="#2b1a4a" stroke-width="1.800" stroke-linecap="round"/>',
    'clock' => '<circle cx="16" cy="16" r="12.500" fill="@orange"/><circle cx="16" cy="16" r="9" fill="#fffaf0"/><path d="M16 10v6.200l4.200 2.600" fill="none" stroke="#92071a" stroke-width="2.400" stroke-linecap="round" stroke-linejoin="round"/>',
    'check' => '<circle cx="16" cy="16" r="12.500" fill="@green"/><path d="M10 16.500l4.200 4.200L22.500 12" fill="none" stroke="#fff" stroke-width="3.400" stroke-linecap="round" stroke-linejoin="round"/>',
    'alert' => '<circle cx="16" cy="16" r="12.500" fill="@red"/><path d="M16 9v8.500" stroke="#fff" stroke-width="3.400" stroke-linecap="round"/><circle cx="16" cy="22.500" r="2" fill="#fff"/>',
    'chart' => '<rect x="4" y="17" width="5.500" height="10" rx="1.300" fill="@red"/><rect x="11.200" y="12" width="5.500" height="15" rx="1.300" fill="@gold"/><rect x="18.400" y="8" width="5.500" height="19" rx="1.300" fill="@green"/><rect x="25.400" y="3.500" width="4.600" height="23.500" rx="1.300" fill="@blue"/>',
    'star' => '<path d="M16 2.800l4 8.300 9.100 1.200-6.700 6.300 1.700 9L16 23.200l-8.100 4.400 1.700-9-6.700-6.300 9.100-1.200z" fill="@red" stroke="#5a0714" stroke-width="1" stroke-linejoin="round"/><path d="M16 2.800v20.400l-8.100 4.400 1.700-9-6.700-6.300 9.100-1.200z" fill="#fff" opacity=".28"/>',
    'bolt' => '<path d="M18.500 2L5.500 18.200h8.300L11.500 30l15-17.500h-8.600z" fill="@orange" stroke="#8a2c02" stroke-width="1" stroke-linejoin="round"/>',
    'table' => '<path d="M6 5a2 2 0 012-2h11.500L26 9.500V27a2 2 0 01-2 2H8a2 2 0 01-2-2z" fill="@violet"/><path d="M19.500 3L26 9.500h-4.500a2 2 0 01-2-2z" fill="@gold"/><path d="M10 24.500v-5h3v5zM14.700 24.500V13h3v11.500zM19.400 24.500V16h3v8.500z" fill="#ffe27a"/>',
];
$shape = $shapes[$name] ?? $shapes['star'];
preg_match_all('/@([a-z]+)/', $shape, $used);
@endphp

<span {{ $attributes->merge(['class' => 'color-icon']) }} aria-hidden="true">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" fill="none">
        <defs>
            @foreach (array_unique($used[1]) as $colour)
                <linearGradient id="{{ $id.$colour }}" x1="0" y1="0" x2=".5" y2="1"><stop stop-color="{{ $stops[$colour][0] }}" /><stop offset="1" stop-color="{{ $stops[$colour][1] }}" /></linearGradient>
            @endforeach
        </defs>
        {!! preg_replace('/@([a-z]+)/', 'url(#'.$id.'$1)', $shape) !!}
    </svg>
</span>
