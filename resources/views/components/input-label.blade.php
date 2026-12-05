@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-mist-100']) }}>
    {{ $value ?? $slot }}
</label>
