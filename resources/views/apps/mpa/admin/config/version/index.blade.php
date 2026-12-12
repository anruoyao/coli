@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/version.index_title') }}"></x-admin.title>

    <x-content>
        @livewire('admin.config.versions')
    </x-content>
@endsection