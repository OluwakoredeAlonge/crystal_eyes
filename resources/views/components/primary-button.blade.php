<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-primary justify-center min-h-[48px] text-base']) }}>
    {{ $slot }}
</button>
