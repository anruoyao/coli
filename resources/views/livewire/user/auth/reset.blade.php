<div>
    <x-account.heading :title="__('auth.new_password')" :description="__('auth.new_password_helper')" />

    <form class="account-form" method="POST" wire:submit.prevent="submitForm" data-account-live-form data-account-success="{{ __('account_ui.password_reset') }}">
        <x-form.user-card :userData="$userData" />
        <x-account.field id="reset-password" name="newPassword" type="password" wire:model.trim="newPassword"
            :label="__('auth.new_password')" autocomplete="new-password"
            :helper="__('auth.password_strength_helper', ['min_length' => config('user.validation.password.min')])" />
        <x-account.submit wire:loading.attr="disabled" wire:target="submitForm">{{ __('labels.continue') }}</x-account.submit>
    </form>

    <div class="account-auth-links">
        <a href="{{ route('user.auth.index') }}">{{ __('auth.back_to_login') }}</a>
    </div>

    @include('livewire.user.auth.parts.agreement', ['accountRedesign' => true])
</div>
