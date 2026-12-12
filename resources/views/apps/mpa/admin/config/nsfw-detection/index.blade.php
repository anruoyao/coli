@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/config.nsfw_detection_settings') }}"></x-admin.title>

    <x-content width="w-full">
        @livewire('admin.config.nsfw-detection')
    </x-content>
@endsection
