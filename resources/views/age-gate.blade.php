@extends('compliance.layout')

@section('title', __('compliance.age_title'))
@section('bodyClass', 'account-page-age')

@section('content')
    <div class="account-age-fallback account-glass" data-age-fallback>
        <x-account.heading :title="__('compliance.age_title')" :description="__('compliance.age_description')" />
        <form class="account-form" method="POST" action="{{ route('age-gate.confirm') }}">
            @csrf
            <input type="hidden" name="redirect" value="{{ $redirect }}">
            <label class="account-check">
                <input type="checkbox" name="confirm" value="1" required>
                <span>{{ __('compliance.age_confirm') }}</span>
            </label>
            @error('confirm')<p class="account-error" role="alert">{{ $message }}</p>@enderror
            <div class="account-actions">
                <a class="account-button" href="{{ route('user.desktop.index') }}">{{ __('compliance.age_decline') }}</a>
                <button class="account-button account-button-primary" type="submit">{{ __('labels.continue') }}</button>
            </div>
        </form>
    </div>
    <div data-account-age></div>
@endsection
