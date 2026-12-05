@props(['user'])

{{-- Members share one picture (there is no upload). The admin keeps their initials. The name always stands next to it. --}}
@if ($user->isSuperAdmin())
    <span {{ $attributes->merge(['class' => 'grid shrink-0 place-items-center rounded-full bg-gradient-to-br from-gold-300 to-gold-500 font-bold text-brand-950']) }} aria-hidden="true">
        {{ Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))->implode('') }}
    </span>
@else
    <img src="/images/magicor-avatar.webp" alt="" width="256" height="256" {{ $attributes->merge(['class' => 'shrink-0 rounded-full object-cover']) }}>
@endif
