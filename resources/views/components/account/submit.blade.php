<fieldset class="account-submit" {{ $attributes }}>
    <button type="submit" class="account-button account-button-primary">
        <span>{{ $slot }}</span>
        <span class="account-button-material" data-account-button wire:ignore aria-hidden="true"></span>
    </button>
</fieldset>
