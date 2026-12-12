@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/config.report_notifications_settings') }}"></x-admin.title>

    <x-content width="w-full">
        @livewire('admin.config.report-notifications')
    </x-content>
@endsection
