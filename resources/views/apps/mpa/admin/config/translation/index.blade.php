@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/config.translation_settings') }}"></x-admin.title>

    <x-content width="w-full">
        @livewire('admin.config.translation')
    </x-content>
@endsection
