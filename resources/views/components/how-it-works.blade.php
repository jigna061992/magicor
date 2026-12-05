@props(['steps'])

<section class="magic-panel p-5 sm:p-6">
    <x-spin-border />
    <h2 class="text-lg font-bold text-white">{{ __('How it works') }}</h2>
    <ol class="mt-4 grid gap-5 md:grid-cols-3">
        @foreach ($steps as [$title, $text])
            <li class="flex gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gold-400 font-bold text-brand-950">{{ $loop->iteration }}</span>
                <div><h3 class="font-semibold text-white">{{ $title }}</h3><p class="mt-0.5 text-sm text-mist-200">{{ $text }}</p></div>
            </li>
        @endforeach
    </ol>
</section>
