<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn justify-center min-h-[48px] text-base']) }}>
    {{ $slot }}
</button>
