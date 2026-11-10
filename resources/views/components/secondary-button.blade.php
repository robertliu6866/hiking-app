@blaze(fold: true)

<button {{ $attributes->merge(['type' => 'button', 'class' => 'ui-btn-ghost']) }}>
    {{ $slot }}
</button>
