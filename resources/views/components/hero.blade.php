@props(['title', 'subtitle' => null])

{{-- Page heading with the MAGICOR logo and its turning light rings. --}}
<div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-8']) }}>
    <div class="min-w-0 py-2">
        <h1 class="magic-title break-words pb-1 text-3xl sm:text-4xl xl:text-5xl">{{ $title }}</h1>
        @if ($subtitle) <p class="mt-2 max-w-xl text-base text-mist-200 sm:text-lg">{{ $subtitle }}</p> @endif
        {{ $slot }}
    </div>
    <div class="magic-emblem my-6 mr-8 hidden md:grid xl:mr-12">
        <img src="/images/admin-logo.webp" alt="" width="400" height="400" class="rounded-full h-36 w-36 xl:h-44 xl:w-44">
    </div>
</div>
