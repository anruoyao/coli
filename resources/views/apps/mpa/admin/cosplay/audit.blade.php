@extends('adminLayout::index')

@section('pageContent')
    <x-page-title :titleText="__('admin/cosplay.audit')"></x-page-title>
    @include('admin::cosplay.nav')
    <x-content>
        @forelse($logs as $log)
            <details class="border-b border-bord-pr py-4 text-lab-pr">
                <summary class="cursor-pointer text-par-m">{{ $log->created_at->format('Y-m-d H:i:s') }} · {{ $log->admin?->name ?? '#' . $log->admin_id }} · {{ $log->action }}</summary>
                <pre class="mt-3 whitespace-pre-wrap break-words text-par-s">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            </details>
        @empty
            <p class="py-8 text-center text-lab-sc">{{ __('admin/cosplay.empty') }}</p>
        @endforelse
        <div class="mt-5">{{ $logs->links('pagination.index') }}</div>
    </x-content>
@endsection
