@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/config.general_settings') }}"></x-admin.title>

	<x-content>
        @livewire('admin.config.general')
	</x-content>
@endsection
