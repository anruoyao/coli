@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Related reports" />
    <x-content width="w-full">
        <p class="mb-4 text-lab-sc">{{ ucfirst($kind) }} #{{ $id }} · <a class="text-brand-900 underline" href="{{ route('admin.moderation.index') }}">Back to moderation</a></p>
        <div class="overflow-x-auto"><table class="admin-ops-table">
            <thead><tr><th>ID</th><th>Reporter</th><th>Status</th><th>Reported at</th><th>Comment</th></tr></thead>
            <tbody>
                @forelse($reports as $report)
                    <tr><td>#{{ $report->id }}</td><td>{{ $report->username ?: '—' }}</td><td>{{ $report->status }}</td><td>{{ $report->created_at }}</td><td class="admin-ops-copy">{{ $report->reporter_comment ?: '—' }}</td></tr>
                @empty<tr><td colspan="5">No related reports.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="mt-4">{{ $reports->links('components.admin.pagination') }}</div>
    </x-content>
@endsection
