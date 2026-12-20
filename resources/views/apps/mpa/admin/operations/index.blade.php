@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/ops_ui.navigation.title')" />
    <x-content width="w-full">
        <ul class="grid gap-3">
            @foreach([
                'admin.dashboard.view' => ['navigation.dashboard', 'admin.dash.index'],
                'admin.moderation.view' => ['navigation.moderation', 'admin.moderation.index'],
                'admin.users.view' => ['navigation.users', 'admin.users.index'],
                'admin.system.view' => ['navigation.system', 'admin.system.index'],
                'admin.audit.view' => ['navigation.audit', 'admin.audit.index'],
                'admin.permissions.manage' => ['permissions.title', 'admin.permissions.index'],
                'admin.reviews.access' => ['reviews.title', 'admin.reviews.index'],
            ] as $permission => [$label, $routeName])
                @can($permission)<li><a class="text-brand-900 underline" href="{{ route($routeName) }}">{{ __('admin/ops_ui.'.$label) }}</a></li>@endcan
            @endforeach
        </ul>
    </x-content>
@endsection
