@extends('adminLayout::index')

@section('pageContent')
    <x-page-title titleText="Moderation workbench" />
    <x-content width="w-full">
        <form method="GET" action="{{ route('admin.moderation.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
            <label class="grid gap-1">Type
                <select name="type" class="admin-ops-input"><option value="">All types</option><option value="content" @selected(($filters['type'] ?? '') === 'content')>Content reviews</option>
                    @foreach(\App\Services\Admin\ModerationQueue::TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1">Severity
                <select name="severity" class="admin-ops-input"><option value="">Any severity</option>
                    @foreach(\App\Services\Admin\ModerationQueue::SEVERITIES as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['severity'] ?? '') == $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1">From<input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="admin-ops-input"></label>
            <label class="grid gap-1">Through<input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="admin-ops-input"></label>
            <label class="grid gap-1">Reporter ID<input type="number" min="1" name="reporter_id" value="{{ $filters['reporter_id'] ?? '' }}" class="admin-ops-input w-32"></label>
            @include('admin::operations.filter-actions', ['listRoute' => 'admin.moderation.index', 'exportRoute' => 'admin.moderation.export'])
        </form>

        <form id="admin-moderation-form" method="POST" action="{{ route('admin.moderation.decide') }}">
            @csrf
            @can('admin.moderation.decide')
                <div class="flex flex-wrap gap-3 items-center mb-4">
                    <button type="button" class="admin-ops-button" data-decision="approve">Approve selected</button>
                    <button type="button" class="admin-ops-button" data-decision="reject">Reject selected</button>
                    <span class="text-lab-sc" id="moderation-selection" aria-live="polite">0 selected</span>
                </div>
            @endcan
            <div class="overflow-x-auto">
                <table class="admin-ops-table">
                    <thead><tr>
                        @can('admin.moderation.decide')<th><input type="checkbox" id="moderation-select-all" aria-label="Select all items on this page"></th>@endcan
                        <th>Item</th><th>Severity</th><th>Due / queued</th><th>Reports</th>
                    </tr></thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr data-moderation-row>
                                @can('admin.moderation.decide')<td><input type="checkbox" name="items[]" value="{{ $item->kind }}:{{ $item->id }}" @checked(in_array($item->kind.':'.$item->id, (array) old('items', []), true)) aria-label="Select {{ $item->kind }} {{ $item->id }}"></td>@endcan
                                <td>
                                    <button type="button" class="text-brand-900 underline text-left" data-preview="moderation-{{ $item->kind }}-{{ $item->id }}">{{ $item->title }}</button>
                                    <div class="text-lab-sc">{{ \App\Services\Admin\ModerationQueue::TYPES[$item->kind] }} #{{ $item->id }}</div>
                                </td>
                                <td>{{ \App\Services\Admin\ModerationQueue::SEVERITIES[$item->severity] }}</td>
                                <td class="{{ ($item->slaBreached ?? false) ? 'text-red-600 font-semibold' : '' }}">@if($item->kind === 'report'){{ ucfirst($item->priority ?? 'normal') }} · @endif{{ $item->queued_at }}</td>
                                <td>@if($item->relatedCount ?? 0)<a class="text-brand-900 underline" href="{{ route('admin.moderation.reports', [$item->kind, $item->id]) }}">{{ $item->relatedCount }} reports</a>@else — @endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-lab-sc">No matching items are awaiting review.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @can('admin.moderation.decide')
                <dialog id="moderation-decision" aria-labelledby="moderation-decision-title" class="admin-ops-dialog">
                    <h2 id="moderation-decision-title" class="font-bold mb-4">Record decision</h2>
                    <p class="text-par-s text-lab-sc mb-3">Approve marks selected reports as processed. Reject dismisses them.</p>
                    <input type="hidden" name="decision" id="moderation-decision-value">
                    <div class="grid gap-3">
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
                        <button type="button" class="admin-ops-button" data-close-dialog>Cancel</button>
                        <x-ui.buttons.pill type="submit" size="sm" :btnText="config('admin_operations.dual_review') ? 'Request second review' : 'Confirm decision'" />
                    </div>
                </dialog>
            @endcan
        </form>

        <div class="mt-4">{{ $items->links('pagination.index') }}</div>
        <dialog id="moderation-drawer" class="admin-ops-dialog admin-ops-drawer" aria-label="Moderation preview">
            <button type="button" class="admin-ops-button mb-4" data-close-dialog>Close preview</button>
            <div id="moderation-preview-content"></div>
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
    </x-content>
    @include('admin::operations.moderation-script')
@endsection
