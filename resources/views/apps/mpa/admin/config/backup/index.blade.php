@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/config.backup_settings') }}"></x-admin.title>

    @livewire('admin.config.backups')
@endsection
