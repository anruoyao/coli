<div>
    <x-account.heading :title="__('auth.restore_access')"
        :description="__('auth.restore_access_helper', ['app_name' => config('app.name')])" />

    <form class="account-form" method="POST" wire:submit.prevent="submitForm" data-account-live-form>
        <x-account.field id="recovery-email" name="emailAddress" type="email" wire:model.trim="emailAddress"
            :label="__('auth.email')" :value="$emailAddress ?? ''" autocomplete="email" />
        <x-account.submit wire:loading.attr="disabled" wire:target="submitForm">{{ __('labels.continue') }}</x-account.submit>
    </form>

    <div class="account-auth-links">
        <a href="{{ route('user.auth.index') }}">{{ __('auth.back_to_login') }}</a>
    </div>

    @include('livewire.user.auth.parts.agreement', ['accountRedesign' => true])
</div>
