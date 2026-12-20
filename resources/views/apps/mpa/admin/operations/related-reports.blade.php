@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/moderation.related.title')" :caption="__('admin/moderation.related.subtitle')" />
    <x-content width="w-full">
        <p class="mb-4 text-lab-sc">{{ __('admin/moderation.types.'.$kind) }} #{{ $id }} · <a class="text-lab-pr underline" href="{{ route('admin.moderation.index', $queueContext ?? []) }}">{{ __('admin/moderation.related.back') }}</a></p>
        <div class="admin-table-scroll" role="region" tabindex="0" aria-label="{{ __('admin/moderation.related.title') }}"><table class="admin-ops-table">
            <thead><tr>
                <th scope="col">ID</th>
                <th scope="col">{{ __('admin/moderation.related.reporter') }}</th>
                <th scope="col">{{ __('admin/moderation.related.status') }}</th>
                <th scope="col">{{ __('admin/moderation.related.reported_at') }}</th>
                <th scope="col">{{ __('admin/moderation.related.comment') }}</th>
            </tr></thead>
            <tbody>
                @forelse($reports as $report)
                    @php($status = \App\Enums\ReportStatus::tryFrom($report->status))
                    <tr>
                        <td>#{{ $report->id }}</td><td>{{ $report->username ?: '—' }}</td>
                        <td><span class="admin-badge">{{ $status?->label() ?? __('admin/moderation.related.unknown_status') }}</span></td>
                        <td>{{ $report->created_at }}</td><td class="admin-ops-copy">{{ filled($report->reporter_comment) ? $report->reporter_comment : '—' }}</td>
                    </tr>
                @empty<tr><td colspan="5">{{ __('admin/moderation.related.empty') }}</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="mt-4">{{ $reports->links('components.admin.pagination') }}</div>
    </x-content>
@endsection
