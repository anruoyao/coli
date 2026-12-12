@extends('compliance.layout')

@section('title', __('compliance.age_title'))

@section('content')
    <h1>{{ __('compliance.age_title') }}</h1>
    <p>{{ __('compliance.age_description') }}</p>
    <form method="POST" action="{{ route('age-gate.confirm') }}">
        @csrf
        <input type="hidden" name="redirect" value="{{ $redirect }}">
        <label class="check">
            <input type="checkbox" name="confirm" value="1" required>
            <span>{{ __('compliance.age_confirm') }}</span>
        </label>
        @error('confirm')<p role="alert">{{ $message }}</p>@enderror
        <div class="actions">
            <button type="submit">{{ __('labels.continue') }}</button>
            <a href="{{ route('user.desktop.index') }}">{{ __('compliance.age_decline') }}</a>
        </div>
    </form>
@endsection
