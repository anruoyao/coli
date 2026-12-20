@extends('adminLayout::index')

@section('pageContent')
    @php
        $types = __('admin/moderation.types');
        $severities = __('admin/moderation.severities');
        $reasons = __('admin/moderation.reasons');
        $queueLink = ['queue' => $queueContext];
        $canDecide = me()->can('admin.moderation.decide');
        $oldItems = old('items');
        $oldItems = is_array($oldItems) ? array_values(array_filter($oldItems, 'is_string')) : [];
        $oldSelection = old('moderation_scope') === 'batch' ? $oldItems : [];
        $draft = ['scope' => old('moderation_scope'), 'action' => old('decision'), 'items' => $oldItems];
    @endphp

    <x-admin.title :titleText="__('admin/moderation.title')" :caption="__('admin/moderation.subtitle')" :plain="true" />
    <div class="admin-toolbar admin-glass admin-moderation-toolbar" aria-label="{{ __('admin/moderation.controls') }}">
        <form method="GET" action="{{ route('admin.moderation.index') }}" aria-label="{{ __('admin/moderation.filters.label') }}">
            <x-admin.filter-field :label="__('admin/moderation.filters.type')" name="type" :options="['' => __('admin/moderation.filters.all_types'), 'content' => __('admin/moderation.filters.content')] + $types" :value="$filters['type'] ?? ''" />
            <x-admin.filter-field :label="__('admin/moderation.filters.severity')" name="severity" :options="['' => __('admin/moderation.filters.all_severities')] + $severities" :value="$filters['severity'] ?? ''" />
            <x-admin.filter-field :label="__('admin/moderation.filters.sla')" name="sla" :options="['' => __('admin/moderation.filters.all_pending'), 'overdue' => __('admin/moderation.filters.overdue_reports')]" :value="$filters['sla'] ?? ''" />
            <x-admin.filter-field :label="__('admin/moderation.filters.from')" type="date" name="from" :value="$filters['from'] ?? ''" />
            <x-admin.filter-field :label="__('admin/moderation.filters.to')" type="date" name="to" :value="$filters['to'] ?? ''" />
            <x-admin.filter-field :label="__('admin/moderation.filters.reporter')" type="number" min="1" name="reporter_id" class="w-28" :value="$filters['reporter_id'] ?? ''" />
            @include('admin::operations.filter-actions', ['listRoute' => 'admin.moderation.index', 'exportRoute' => 'admin.moderation.export'])
        </form>
        <p class="admin-caption">{{ __('admin/moderation.filters.date_hint') }}</p>
        <div id="moderation-batch" class="admin-toolbar-actions admin-moderation-batch">
            @if($canDecide)
                <x-admin.button data-moderation-decision="approve" aria-haspopup="dialog" aria-controls="moderation-decision" :disabled="$items->isEmpty()">{{ __('admin/moderation.decision.approve_selected') }}</x-admin.button>
                <x-admin.button data-moderation-decision="reject" aria-haspopup="dialog" aria-controls="moderation-decision" variant="danger" :disabled="$items->isEmpty()">{{ __('admin/moderation.decision.reject_selected') }}</x-admin.button>
                <span class="admin-caption" id="moderation-selection" role="status" aria-live="polite">{{ __('admin/moderation.client.selected', ['count' => 0]) }}</span>
            @endif
            <span class="admin-caption"><kbd>J</kbd> / <kbd>K</kbd> {{ __('admin/moderation.shortcuts.preview') }} · <kbd>?</kbd> {{ __('admin/moderation.shortcuts.help') }}</span>
        </div>
    </div>

    @if($items->isNotEmpty())
        <p class="admin-caption mb-2">{{ __('admin/moderation.results', ['first' => $items->firstItem(), 'last' => $items->lastItem(), 'total' => $items->total()]) }}</p>
    @endif
    <noscript><p class="admin-caption mb-2">{{ __('admin/moderation.scripting_required') }}</p></noscript>

    <div id="moderation-workbench" data-copy="{{ json_encode(__('admin/moderation.client'), JSON_THROW_ON_ERROR) }}">
        <div class="admin-table-scroll admin-moderation-table" tabindex="0" role="region" aria-label="{{ __('admin/moderation.queue_label') }}">
            <table class="admin-ops-table">
                <thead><tr>
                    @if($canDecide)
                        <th scope="col" class="admin-check-cell"><label class="admin-check"><input type="checkbox" id="moderation-select-all" aria-label="{{ __('admin/moderation.select_all') }}" @disabled($items->isEmpty())></label></th>
                    @endif
                    <th scope="col">{{ __('admin/moderation.columns.item') }}</th>
                    <th scope="col">{{ __('admin/moderation.filters.severity') }}</th>
                    <th scope="col">{{ __('admin/moderation.columns.timing') }}</th>
                    <th scope="col">{{ __('admin/moderation.columns.reports') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($items as $item)
                        @php($itemLabel = $types[$item->kind].' #'.$item->id)
                        <tr data-moderation-row data-item="{{ $item->kind }}:{{ $item->id }}" data-kind="{{ $item->kind }}" data-label="{{ $itemLabel }}">
                            @if($canDecide)
                                <td class="admin-check-cell"><label class="admin-check"><input type="checkbox" @checked(in_array($item->kind.':'.$item->id, $oldSelection, true)) aria-label="{{ __('admin/moderation.select_item', ['item' => $itemLabel]) }}"></label></td>
                            @endif
                            <td>
                                <button type="button" class="text-lab-pr underline text-left" aria-haspopup="dialog" aria-controls="moderation-drawer" data-preview="moderation-{{ $item->kind }}-{{ $item->id }}">{{ $item->title }}</button>
                                <div class="admin-moderation-row-meta">{{ $itemLabel }}</div>
                            </td>
                            <td><span class="admin-badge" data-tone="{{ (int) $item->severity === 3 ? 'danger' : '' }}">{{ $severities[$item->severity] }}</span></td>
                            <td>
                                @if($item->kind === 'report')
                                    {{ $item->queued_at ? __('admin/moderation.timing.due', ['time' => $item->queued_at]) : __('admin/moderation.timing.no_deadline') }}
                                    @if($item->slaBreached)<span class="admin-badge" data-tone="danger">{{ __('admin/moderation.timing.overdue') }}</span>@endif
                                @else
                                    {{ $item->queued_at ? __('admin/moderation.timing.queued', ['time' => $item->queued_at]) : '—' }}
                                @endif
                            </td>
                            <td>
                                @if($item->relatedCount ?? 0)
                                    <a class="text-lab-pr underline" href="{{ route('admin.moderation.reports', ['kind' => $item->kind, 'id' => $item->id] + $queueLink) }}">{{ __('admin/moderation.related.count', ['count' => $item->relatedCount]) }}</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canDecide ? 5 : 4 }}" class="text-lab-sc">{{ __('admin/moderation.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($canDecide)
            <dialog id="moderation-decision" aria-labelledby="moderation-decision-title" aria-describedby="moderation-decision-note" class="admin-ops-dialog">
                <h2 id="moderation-decision-title" class="font-bold mb-2">{{ __('admin/moderation.decision.title') }}</h2>
                <p id="moderation-decision-note" class="text-par-s text-lab-sc mb-2">{{ __('admin/moderation.decision.'.(config('admin_operations.dual_review') ? 'second_review_hint' : 'immediate_hint')) }}</p>
                <ul id="moderation-decision-consequences" class="text-par-s list-disc ps-5 mb-4"></ul>
                <form id="admin-moderation-form" method="POST" action="{{ route('admin.moderation.decide', $queueLink) }}" data-draft="{{ json_encode($draft, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}">
                    @csrf
                    <input type="hidden" name="decision" id="moderation-decision-value">
                    <input type="hidden" name="moderation_scope" id="moderation-decision-scope">
                    <div id="moderation-decision-items"></div>
                    <div class="admin-dialog-section grid gap-3">
                        <label class="grid gap-1">{{ __('admin/moderation.decision.level') }}
                            <select name="level" class="admin-ops-input" required autofocus>
                                <option value="" disabled @selected(! in_array(old('level'), [1, 2, 3, '1', '2', '3'], true))>{{ __('admin/moderation.decision.choose_level') }}</option>
                                @foreach($severities as $key => $label)<option value="{{ $key }}" @selected(old('level') == $key)>{{ $label }}</option>@endforeach
                            </select>
                        </label>
                        <label class="grid gap-1">{{ __('admin/moderation.decision.category') }}
                            <select name="category" class="admin-ops-input" required>
                                <option value="" disabled @selected(! in_array(old('category'), array_keys($reasons), true))>{{ __('admin/moderation.decision.choose_category') }}</option>
                                @foreach($reasons as $key => $label)<option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>@endforeach
                            </select>
                        </label>
                        <label class="grid gap-1">{{ __('admin/moderation.decision.reason') }}<textarea name="reason" required maxlength="1000" rows="4" class="admin-ops-input">{{ is_string(old('reason')) ? old('reason') : '' }}</textarea></label>
                    </div>
                    <div class="flex justify-end gap-3 mt-4">
                        <x-admin.button data-close-dialog>{{ __('admin/moderation.decision.cancel') }}</x-admin.button>
                        <x-admin.button type="submit" variant="primary">{{ __('admin/moderation.decision.'.(config('admin_operations.dual_review') ? 'request_second_review' : 'confirm')) }}</x-admin.button>
                    </div>
                </form>
            </dialog>
        @endif
    </div>

    <div class="mt-4">{{ $items->links('components.admin.pagination') }}</div>
    <dialog id="moderation-drawer" class="admin-ops-dialog admin-ops-drawer" aria-labelledby="moderation-preview-label">
        <div class="admin-drawer-heading">
            <span id="moderation-preview-label" class="admin-caption" aria-live="polite">{{ __('admin/moderation.preview.label') }}</span>
            <x-admin.button data-close-dialog autofocus>{{ __('admin/moderation.preview.close') }}</x-admin.button>
        </div>
        <div id="moderation-preview-content" class="admin-dialog-section"></div>
    </dialog>
    @foreach($items as $item)
        <template id="moderation-{{ $item->kind }}-{{ $item->id }}">
            <div class="text-lab-sc text-par-s mb-2">
                {{ $types[$item->kind] }} #{{ $item->id }} · {{ $severities[$item->severity] }}
                @if($item->slaBreached)<span class="admin-badge" data-tone="danger">{{ __('admin/moderation.timing.overdue') }}</span>@endif
            </div>
            <h2 class="font-bold text-xl mb-3">{{ $item->title }}</h2>
            @if($item->details !== '')<p class="admin-ops-copy text-lab-sc mb-3">{{ $item->details }}</p>@endif
            @if(filled($item->reportComment))
                <p class="text-lab-sc text-par-s">{{ __('admin/moderation.related.comment') }}</p>
                <p class="admin-ops-copy mb-4">{{ $item->reportComment }}</p>
            @endif
            <p class="admin-ops-copy mb-5">{{ $item->text !== '' ? $item->text : __('admin/moderation.preview.no_text') }}</p>
            @if($item->media->isNotEmpty())
                <details class="mb-5" data-preview-media>
                    <summary class="cursor-pointer underline">{{ __('admin/moderation.preview.media', ['count' => $item->media->count()]) }}</summary>
                    <div class="grid gap-3 mt-3">
                        @foreach($item->media as $media)
                            @if($media['type'] === 'video')
                                <video controls preload="none" data-media-src="{{ $media['url'] }}" class="max-w-full" aria-label="{{ __('admin/moderation.preview.video') }}"></video>
                            @elseif($media['type'] === 'audio')
                                <audio controls preload="none" data-media-src="{{ $media['url'] }}" aria-label="{{ __('admin/moderation.preview.audio') }}"></audio>
                            @else
                                <img loading="lazy" data-media-src="{{ $media['url'] }}" alt="{{ __('admin/moderation.preview.attachment') }}" class="max-w-full" referrerpolicy="no-referrer">
                            @endif
                        @endforeach
                    </div>
                </details>
            @endif
            <div class="flex flex-wrap gap-3">
                @if($item->link)<a class="text-lab-pr underline" href="{{ $item->link }}">{{ __('admin/moderation.preview.open_item') }}</a>@endif
                @if($item->canQueueReportedPost && $canDecide)
                    <form method="POST" action="{{ route('admin.moderation.queue', ['kind' => 'post', 'id' => $item->targetId] + $queueLink) }}">
                        @csrf
                        <button type="submit" class="text-lab-pr underline">{{ __('admin/moderation.preview.queue_reported_post') }}</button>
                    </form>
                @endif
                @if($item->relatedCount ?? 0)<a class="text-lab-pr underline" href="{{ route('admin.moderation.reports', ['kind' => $item->kind, 'id' => $item->id] + $queueLink) }}">{{ __('admin/moderation.related.link', ['count' => $item->relatedCount]) }}</a>@endif
            </div>
            @if($canDecide)
                <div class="mt-5 flex flex-wrap gap-3">
                    <x-admin.button data-moderation-decision="approve" aria-haspopup="dialog" aria-controls="moderation-decision">{{ __('admin/moderation.decision.approve_item') }}</x-admin.button>
                    <x-admin.button data-moderation-decision="reject" aria-haspopup="dialog" aria-controls="moderation-decision" variant="danger">{{ __('admin/moderation.decision.reject_item') }}</x-admin.button>
                </div>
                <p class="admin-caption mt-2">{{ __('admin/moderation.decision.single_hint') }}</p>
            @endif
        </template>
    @endforeach
@endsection
