@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/sitemap.index_title') }}"></x-admin.title>

    <x-content>
        @livewire('admin.config.sitemap')
    </x-content>
@endsection