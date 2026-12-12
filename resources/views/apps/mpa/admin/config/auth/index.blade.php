@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/config.auth_settings') }}"></x-admin.title>

    <x-content width="w-full">
		@livewire('admin.config.auth')
	</x-content>
@endsection
