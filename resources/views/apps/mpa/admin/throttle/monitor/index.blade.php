@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/throttle.index_title') }}"></x-admin.title>

    <x-content>
        @livewire('admin.throttle.throttle-monitor')
    </x-content>
@endsection
