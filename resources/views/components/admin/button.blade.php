@props(['type' => 'button', 'variant' => 'quiet'])

<span class="admin-button-mount">
    <button type="{{ $type }}" {{ $attributes->class(['admin-ops-button', 'admin-button-primary' => $variant === 'primary', 'admin-button-danger' => $variant === 'danger']) }}>{{ $slot }}</button>
</span>
