@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-bold text-sm', 'style' => 'color: var(--text)']) }}>
    {{ $value ?? $slot }}
</label>
