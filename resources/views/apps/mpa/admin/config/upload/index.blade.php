@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/config.upload_settings') }}"></x-admin.title>

    <x-content width="w-full">
		@livewire('admin.config.upload')
	</x-content>
@endsection
