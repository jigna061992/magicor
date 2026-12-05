<button {{ $attributes->merge(['type' => 'submit', 'class' => 'magic-button h-11 rounded-xl text-sm']) }}>
    {{ $slot }}
</button>
