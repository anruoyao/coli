<div>
    <x-account.heading :title="__('auth.signin')" :description="__('auth.login_to_app.caption')" />

    <form class="account-form" method="POST" wire:submit.prevent="submitForm" data-account-live-form data-account-success="{{ __('account_ui.signed_in') }}">
        <x-account.field id="account-login" name="authCreds.login" wire:model.trim="authCreds.login"
            :label="__('auth.login_or_email')" :value="$authCreds['login']" autocomplete="username" />

        @if($loginStep == 2)
            <x-account.field id="account-password" name="authCreds.password" type="password"
                wire:model.trim="authCreds.password" :label="__('auth.password_label')" autocomplete="current-password" />

            <label class="account-check">
                <input type="checkbox" wire:model.trim="authCreds.remember" name="authCreds.remember">
                <span>{{ __('auth.remember_me') }}</span>
            </label>
        @endif

        <x-account.submit wire:loading.attr="disabled" wire:target="submitForm">
            {{ $loginStep == 2 ? __('auth.signin') : __('labels.continue') }}
        </x-account.submit>
    </form>

    <div class="account-auth-links">
        <a href="{{ route('user.auth.forgot') }}">{{ __('auth.forgot_password') }}</a>
        <a href="{{ route('user.auth.signup') }}">{{ __('auth.create_account') }}</a>
    </div>

    @include('livewire.user.auth.parts.social-buttons')
    @include('livewire.user.auth.parts.agreement', ['accountRedesign' => true])
</div>
