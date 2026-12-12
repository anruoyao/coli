<div>
    <x-account.heading :title="__($messageKey . '.title')"
        :description="__($messageKey . '.caption', ['email_address' => $confirmationData->email])" />
    <span hidden data-account-toast="{{ __($messageKey . '.title') }}"></span>

    <form class="account-form" method="POST" wire:submit.prevent="submitForm" data-account-live-form>
        @if($emailResent)
            <p class="account-status" role="status" data-account-toast="{{ __('auth.resend_link_success') }}">
                {{ __('auth.resend_link_success') }}
            </p>
        @else
            <p class="account-hint">{{ __('auth.resend_link_helper') }}</p>
        @endif

        <x-account.submit wire:loading.attr="disabled" wire:target="submitForm">{{ __('auth.resend_link') }}</x-account.submit>
        @error('resend-timeout')<p class="account-error" role="alert">{{ $message }}</p>@enderror
    </form>

    <div class="account-auth-links">
        <a href="{{ route('user.auth.index') }}">{{ __('auth.back_to_login') }}</a>
    </div>

    @include('livewire.user.auth.parts.agreement', ['accountRedesign' => true])
</div>
