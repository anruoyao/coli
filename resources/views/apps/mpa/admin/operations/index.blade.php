@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Admin operations" />
    <x-content width="w-full">
        <ul class="grid gap-3">
            @foreach([
                'admin.dashboard.view' => ['Dashboard', 'admin.dash.index'],
                'admin.moderation.view' => ['Moderation', 'admin.moderation.index'],
                'admin.users.view' => ['Users', 'admin.users.index'],
                'admin.system.view' => ['System health', 'admin.system.index'],
                'admin.audit.view' => ['Audit log', 'admin.audit.index'],
                'admin.permissions.manage' => ['Role permissions', 'admin.permissions.index'],
                'admin.reviews.access' => ['Second review', 'admin.reviews.index'],
            ] as $permission => [$label, $routeName])
                @can($permission)<li><a class="text-brand-900 underline" href="{{ route($routeName) }}">{{ $label }}</a></li>@endcan
            @endforeach
        </ul>
    </x-content>
@endsection
