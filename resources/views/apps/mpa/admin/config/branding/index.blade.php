@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/brand.index_title') }}"></x-admin.title>

    <x-content width="w-full">
        @livewire('admin.config.branding')
    </x-content>
@endsection
