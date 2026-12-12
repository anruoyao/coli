@if(count($activeSocialDrivers))
    <div class="account-social">
        <p>{{ __('auth.or_continue') }}</p>
        <div class="account-social-grid">
            @foreach(collect($activeSocialDrivers)->take($showAllSocialOptions ? count($activeSocialDrivers) : 4) as $driver)
                <a class="account-button" href="{{ route($driver['meta']['url']) }}">
                    <img src="{{ asset($driver['meta']['logo']) }}" alt="" width="20" height="20">
                    <span>{{ __('auth.login_with', ['provider_name' => $driver['meta']['name']]) }}</span>
                </a>
            @endforeach
        </div>
        @if(count($activeSocialDrivers) > 4 && !$showAllSocialOptions)
            <button type="button" class="account-button account-button-link" wire:click="showAllSocialLoginOptions" wire:loading.attr="disabled">
                {{ __('auth.other_options') }}
            </button>
        @endif
    </div>
@endif
