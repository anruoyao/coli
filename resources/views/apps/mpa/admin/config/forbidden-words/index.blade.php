@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="{{ __('admin/forbidden_words.title') }}"></x-admin.title>

    <x-content width="w-full">
        @livewire('admin.config.forbidden-words')
    </x-content>
@endsection
