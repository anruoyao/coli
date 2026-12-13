@extends('compliance.layout')

@section('title', __('compliance.dmca_title'))
@section('bodyClass', 'account-page-dmca')

@section('content')
    <div class="account-dmca-layout">
        <div class="account-dmca-intro">
            <a class="account-brand" href="{{ route('user.desktop.index') }}">{{ config('app.name') }}</a>
            <x-account.heading :title="__('compliance.dmca_title')" :description="__('compliance.dmca_description')" />
            <div data-account-accordion class="account-steps">
                @foreach(__('account_ui.dmca_steps') as $step => $copy)
                    <details data-step="{{ $step }}" @if($loop->first) open @endif>
                        <summary>{{ $copy['title'] }}</summary>
                        <p>{{ $copy['description'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
        <section class="account-dmca-card" aria-labelledby="dmca-form-title">
            <h2 id="dmca-form-title">{{ __('account_ui.dmca_form') }}</h2>
            @if(session('dmca_received'))
                <p class="account-status" role="status" data-account-toast="{{ __('compliance.dmca_received', ['id' => session('dmca_received')]) }}">
                    {{ __('compliance.dmca_received', ['id' => session('dmca_received')]) }}
                </p>
            @endif
            @if($errors->any())
                <p class="account-error" role="alert">{{ __('account_ui.dmca_errors') }}</p>
            @endif
            <form class="account-form" method="POST" action="{{ route('dmca.store') }}" data-account-dmca>
                @csrf
                <div class="account-contact-fields">
                    <x-account.field id="dmca-name" name="reporter_name" :label="__('compliance.reporter_name')"
                        autocomplete="name" maxlength="255" :value="old('reporter_name')" required />
                    <x-account.field id="dmca-email" name="reporter_email" :label="__('compliance.reporter_email')" type="email"
                        autocomplete="email" maxlength="255" :value="old('reporter_email')" required />
                </div>
                <x-account.field id="dmca-url" name="target_url" :label="__('compliance.target_url')" type="url"
                    maxlength="2048" :value="old('target_url')" required />
                <div class="account-field">
                    <label for="dmca-description">{{ __('compliance.complaint_description') }}</label>
                    <textarea id="dmca-description" name="description" rows="5" maxlength="10000" required
                        @if($errors->has('description')) aria-invalid="true" aria-describedby="dmca-description-error" @endif>{{ old('description') }}</textarea>
                    @error('description')<p class="account-error" id="dmca-description-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="account-field">
                    <label class="account-check">
                        <input name="good_faith" type="checkbox" value="1" @checked(old('good_faith')) required
                            @if($errors->has('good_faith')) aria-invalid="true" aria-describedby="dmca-good-faith-error" @endif>
                        <span>{{ __('compliance.good_faith') }}</span>
                    </label>
                    @error('good_faith')<p class="account-error" id="dmca-good-faith-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div data-account-slide data-label="{{ __('account_ui.dmca_slide') }}" data-pending="{{ __('account_ui.dmca_pending') }}"
                    data-error="{{ __('account_ui.dmca_errors') }}"></div>
                <details class="account-submit-options">
                    <summary>{{ __('account_ui.dmca_confirm') }}</summary>
                    <button class="account-button account-button-primary" type="submit" data-confirm-button>{{ __('compliance.submit_complaint') }}</button>
                </details>
            </form>
            <a class="account-button account-button-link" href="{{ route('user.desktop.index') }}">{{ __('labels.back_to_home') }}</a>
        </section>
    </div>
@endsection
