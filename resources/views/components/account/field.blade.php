@props(['id', 'name', 'label', 'type' => 'text', 'value' => '', 'helper' => null])

<div class="account-field" data-account-field
    @if($type === 'password') data-show-password="{{ __('account_ui.show_password') }}" data-hide-password="{{ __('account_ui.hide_password') }}" @endif>
    <div class="account-field-native">
        <label for="{{ $id }}">{{ $label }}</label>
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" {{ $attributes }}
            aria-describedby="{{ $id }}-feedback" @if($errors->has($name)) aria-invalid="true" @endif>
        @if($type === 'password')<div class="account-password-tools" data-account-password-tools wire:ignore></div>@endif
    </div>
    <div id="{{ $id }}-feedback" class="account-field-feedback">
        @if($helper)<p>{{ $helper }}</p>@endif
        @error($name)<p class="account-error" role="alert" data-account-error>{{ $message }}</p>@enderror
    </div>
</div>
