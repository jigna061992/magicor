<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex h-11 items-center rounded-xl border border-white/25 px-5 text-sm font-semibold text-mist-100 hover:bg-white/10 disabled:opacity-40']) }}>
    {{ $slot }}
</button>
