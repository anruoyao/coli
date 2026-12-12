<fieldset class="account-submit" {{ $attributes }}>
    <span class="account-button-native">
        <button type="submit" class="account-button account-button-primary">{{ $slot }}</button>
    </span>
    <span data-account-button wire:ignore></span>
</fieldset>
