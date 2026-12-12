@extends('compliance.layout')

@section('title', __('compliance.dmca_title'))

@section('content')
    <h1>{{ __('compliance.dmca_title') }}</h1>
    <p>{{ __('compliance.dmca_description') }}</p>
    @if(session('dmca_received'))
        <p role="status">{{ __('compliance.dmca_received', ['id' => session('dmca_received')]) }}</p>
    @endif
    @if($errors->any())
        <ul role="alert">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <form method="POST" action="{{ route('dmca.store') }}">
        @csrf
        <label>{{ __('compliance.reporter_name') }}<input name="reporter_name" autocomplete="name" maxlength="255" value="{{ old('reporter_name') }}" required></label>
        <label>{{ __('compliance.reporter_email') }}<input name="reporter_email" type="email" autocomplete="email" maxlength="255" value="{{ old('reporter_email') }}" required></label>
        <label>{{ __('compliance.target_url') }}<input name="target_url" type="url" maxlength="2048" value="{{ old('target_url') }}" required></label>
        <label>{{ __('compliance.complaint_description') }}<textarea name="description" rows="6" maxlength="10000" required>{{ old('description') }}</textarea></label>
        <label class="check"><input name="good_faith" type="checkbox" value="1" @checked(old('good_faith')) required><span>{{ __('compliance.good_faith') }}</span></label>
        <div class="actions">
            <button type="submit">{{ __('compliance.submit_complaint') }}</button>
            <a href="{{ route('user.desktop.index') }}">{{ __('labels.back_to_home') }}</a>
        </div>
    </form>
@endsection
