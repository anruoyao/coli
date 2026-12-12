<div>
    <x-account.heading :title="__('auth.create_account')" :description="__('auth.signup_for_app.caption')" />

    <form class="account-form" method="POST" wire:submit.prevent="submitForm" data-account-live-form>
        <x-account.field id="signup-email" name="emailAddress" type="email" wire:model.trim="emailAddress"
            :label="__('auth.email')" :value="$emailAddress ?? ''" autocomplete="email" />
        <x-account.submit wire:loading.attr="disabled" wire:target="submitForm">
            {{ __('auth.email_continue') }}
        </x-account.submit>
    </form>

    <div class="account-auth-links">
        <a href="{{ route('user.auth.index') }}">{{ __('auth.already_have_account') }} {{ __('auth.signin') }}</a>
    </div>

    @include('livewire.user.auth.parts.social-buttons')
    @include('livewire.user.auth.parts.agreement', ['accountRedesign' => true])
</div>
