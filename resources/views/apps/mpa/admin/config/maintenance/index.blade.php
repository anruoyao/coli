@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/maintenance.index_title') }}"></x-admin.title>

    <x-content>
        @livewire('admin.config.maintenance')
    </x-content>
@endsection