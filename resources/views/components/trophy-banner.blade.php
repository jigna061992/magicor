@props(['href'])

{{-- The client's picture says "Earn Forever". The project must not promise income (CLAUDE.md section 6). --}}
<section {{ $attributes->merge(['class' => 'magic-neon trophy-banner']) }}>
    <x-spin-border />
    <img src="/images/admin-trophy.webp" alt="" width="520" height="413" loading="lazy">
    <div>
        <p class="text-2xl font-bold italic leading-tight text-white 2xl:text-3xl">{{ __('Grow Together…') }}<br><span class="magic-title pr-1">{{ __('Learn Together…') }}</span></p>
        <p class="mb-4 mt-3 text-sm text-mist-100">{{ __('Magicor – The Magic of One Circle') }}</p>
        <a href="{{ $href }}" class="gold-pill"><x-icon name="star" class="h-4 w-4 fill-current" /> {{ __('Read Project Guide') }} <span aria-hidden="true">&rarr;</span></a>
    </div>
</section>
