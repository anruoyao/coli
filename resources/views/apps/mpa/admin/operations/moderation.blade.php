@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Moderation workbench" :plain="true" />
    <div class="admin-toolbar admin-glass admin-moderation-toolbar" aria-label="Queue controls">
        <form method="GET" action="{{ route('admin.moderation.index') }}" aria-label="Moderation filters">
            <x-admin.filter-field label="Type" name="type" :options="['' => 'All types', 'content' => 'Content reviews'] + \App\Services\Admin\ModerationQueue::TYPES" :value="$filters['type'] ?? ''" />
            <x-admin.filter-field label="Severity" name="severity" :options="['' => 'Any severity'] + \App\Services\Admin\ModerationQueue::SEVERITIES" :value="$filters['severity'] ?? ''" />
            <x-admin.filter-field label="From" type="date" name="from" :value="$filters['from'] ?? ''" />
            <x-admin.filter-field label="Through" type="date" name="to" :value="$filters['to'] ?? ''" />
            <x-admin.filter-field label="Reporter ID" type="number" min="1" name="reporter_id" class="w-28" :value="$filters['reporter_id'] ?? ''" />
            @include('admin::operations.filter-actions', ['listRoute' => 'admin.moderation.index', 'exportRoute' => 'admin.moderation.export'])
        </form>
        <div class="admin-toolbar-actions admin-moderation-batch">
            @can('admin.moderation.decide')
                <x-admin.button data-moderation-decision="approve">Approve selected</x-admin.button>
                <x-admin.button data-moderation-decision="reject" variant="danger">Reject selected</x-admin.button>
                <span class="admin-caption" id="moderation-selection" role="status" aria-live="polite">0 selected</span>
            @endcan
            <span class="admin-caption"><kbd>J</kbd> / <kbd>K</kbd> navigate · <kbd>?</kbd> shortcuts</span>
        </div>
    </div>

    <form id="admin-moderation-form" method="POST" action="{{ route('admin.moderation.decide') }}">
        @csrf
        <div class="admin-table-scroll admin-moderation-table" tabindex="0" role="region" aria-label="Moderation queue">
            <table class="admin-ops-table">
                <thead><tr>
                    @can('admin.moderation.decide')<th scope="col" class="admin-check-cell"><label class="admin-check"><input type="checkbox" id="moderation-select-all" aria-label="Select all items on this page"></label></th>@endcan
                    <th scope="col">Item</th><th scope="col">Severity</th><th scope="col">Due / queued</th><th scope="col">Reports</th>
                </tr></thead>
                <tbody>
                    @forelse($items as $item)
                        <tr data-moderation-row>
                            @can('admin.moderation.decide')<td class="admin-check-cell"><label class="admin-check"><input type="checkbox" name="items[]" value="{{ $item->kind }}:{{ $item->id }}" @checked(in_array($item->kind.':'.$item->id, (array) old('items', []), true)) aria-label="Select {{ $item->kind }} {{ $item->id }}"></label></td>@endcan
                            <td>
                                <button type="button" class="text-brand-900 underline text-left" aria-haspopup="dialog" aria-controls="moderation-drawer" data-preview="moderation-{{ $item->kind }}-{{ $item->id }}">{{ $item->title }}</button>
                                <div class="admin-moderation-row-meta">{{ \App\Services\Admin\ModerationQueue::TYPES[$item->kind] }} #{{ $item->id }}</div>
                            </td>
                            <td><span class="admin-badge" data-tone="{{ match ((int) $item->severity) { 3 => 'danger', 2 => 'warning', default => '' } }}">{{ \App\Services\Admin\ModerationQueue::SEVERITIES[$item->severity] }}</span></td>
                            <td class="{{ ($item->slaBreached ?? false) ? 'text-red-600 font-semibold' : '' }}">@if($item->kind === 'report'){{ ucfirst($item->priority ?? 'normal') }} · @endif{{ $item->queued_at ?? '—' }}
                                @if($item->slaBreached ?? false)<span class="block">SLA breached</span>@endif
                            </td>
                            <td>@if($item->relatedCount ?? 0)<a class="text-brand-900 underline" href="{{ route('admin.moderation.reports', [$item->kind, $item->id]) }}">{{ $item->relatedCount }} reports</a>@else — @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ me()->can('admin.moderation.decide') ? 5 : 4 }}" class="text-lab-sc">No matching items are awaiting review.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @can('admin.moderation.decide')
            <dialog id="moderation-decision" aria-labelledby="moderation-decision-title" class="admin-ops-dialog">
                <h2 id="moderation-decision-title" class="font-bold mb-4">Record decision</h2>
                <p class="text-par-s text-lab-sc mb-3">Approve marks selected reports as processed. Reject dismisses them.</p>
                <input type="hidden" name="decision" id="moderation-decision-value">
                <div class="admin-dialog-section grid gap-3">
                    <label class="grid gap-1">Decision level
                        <select name="level" class="admin-ops-input" required>
                            @foreach(\App\Services\Admin\ModerationQueue::SEVERITIES as $key => $label)<option value="{{ $key }}" @selected(old('level') == $key)>{{ $label }}</option>@endforeach
                        </select>
                    </label>
                    <label class="grid gap-1">Reason category
                        <select name="category" class="admin-ops-input" required>
                            @foreach(\App\Services\Admin\ModerationQueue::REASONS as $key => $label)<option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>@endforeach
                        </select>
                    </label>
                    <label class="grid gap-1">Reason<textarea name="reason" required maxlength="1000" rows="4" class="admin-ops-input">{{ old('reason') }}</textarea></label>
                </div>
                <div class="flex justify-end gap-3 mt-4">
                    <x-admin.button data-close-dialog>Cancel</x-admin.button>
                    <x-admin.button type="submit" variant="primary">{{ config('admin_operations.dual_review') ? 'Request second review' : 'Confirm decision' }}</x-admin.button>
                </div>
            </dialog>
        @endcan
    </form>

    <div class="mt-4">{{ $items->links('components.admin.pagination') }}</div>
    <dialog id="moderation-drawer" class="admin-ops-dialog admin-ops-drawer" aria-label="Moderation preview">
        <div class="admin-drawer-heading">
            <span class="admin-caption">Queue preview</span>
            <x-admin.button data-close-dialog>Close preview</x-admin.button>
        </div>
        <div id="moderation-preview-content" class="admin-dialog-section"></div>
    </dialog>
    @foreach($items as $item)
        <template id="moderation-{{ $item->kind }}-{{ $item->id }}">
            <div class="text-lab-sc text-par-s mb-2">{{ \App\Services\Admin\ModerationQueue::TYPES[$item->kind] }} #{{ $item->id }} · {{ \App\Services\Admin\ModerationQueue::SEVERITIES[$item->severity] }}{{ ($item->slaBreached ?? false) ? ' · SLA breached' : '' }}</div>
            <h2 class="font-bold text-xl mb-3">{{ $item->title }}</h2>
            <p class="admin-ops-copy text-lab-sc mb-4">{{ $item->details }}</p>
            <p class="admin-ops-copy mb-5">{{ $item->text ?: 'No text available.' }}</p>
            @if($item->media->isNotEmpty())
                <details class="mb-5">
                    <summary class="cursor-pointer text-brand-900">Show media ({{ $item->media->count() }})</summary>
                    <div class="grid gap-3 mt-3">
                        @foreach($item->media as $media)
                            @if($media['type'] === 'video')
                                <video controls preload="none" src="{{ $media['url'] }}" class="max-w-full" aria-label="Post video"></video>
                            @elseif($media['type'] === 'audio')
                                <audio controls preload="none" src="{{ $media['url'] }}" aria-label="Post audio"></audio>
                            @else
                                <img loading="lazy" src="{{ $media['url'] }}" alt="Post attachment" class="max-w-full" referrerpolicy="no-referrer">
                            @endif
                        @endforeach
                    </div>
                </details>
            @endif
            <div class="flex flex-wrap gap-3">
                @if($item->link)<a class="text-brand-900 underline" href="{{ $item->link }}">Open item</a>@endif
                @if($item->canQueueReportedPost && me()->can('admin.moderation.decide'))
                    <form method="POST" action="{{ route('admin.moderation.queue', ['post', $item->targetId]) }}">
                        @csrf
                        <button type="submit" class="text-brand-900 underline">Queue reported post</button>
                    </form>
                @endif
                @if($item->relatedCount ?? 0)<a class="text-brand-900 underline" href="{{ route('admin.moderation.reports', [$item->kind, $item->id]) }}">Related reports ({{ $item->relatedCount }})</a>@endif
            </div>
        </template>
    @endforeach
@endsection
