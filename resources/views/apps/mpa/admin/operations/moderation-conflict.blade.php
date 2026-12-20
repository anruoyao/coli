@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/moderation.errors.title')" :plain="true" />
    <div class="admin-panel">
        <p role="alert" class="admin-ops-copy">{{ $message }}</p>
        @if($backUrl)
            <a href="{{ $backUrl }}" class="admin-ops-button mt-4">{{ __('admin/moderation.errors.back') }}</a>
        @endif
    </div>
@endsection
