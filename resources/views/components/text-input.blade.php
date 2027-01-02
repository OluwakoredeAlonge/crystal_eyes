@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'inp min-h-[48px] text-base']) }}>
