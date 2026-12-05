@props(['active'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium '.($active ? 'bg-night-950/55 text-emerald-300' : 'bg-night-950/55 text-rose-300')]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $active ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
    {{ $active ? __('Active') : __('Inactive') }}
</span>
