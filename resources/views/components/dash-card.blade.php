@props(['title', 'icon', 'note' => null])

{{-- One separate card of the dashboard: icon, title, an optional note or link on the right, then the content. --}}
<section {{ $attributes->merge(['class' => 'magic-neon min-w-0 p-4 sm:p-6']) }}>
    <x-spin-border />
    <div class="chart-head">
        <h2><x-glow-icon :name="$icon" class="h-7 w-7" /> {{ $title }}</h2>
        {{ $note }}
    </div>
    {{ $slot }}
</section>
