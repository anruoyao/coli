@extends('adminLayout::index')

@section('headerButtons')
    <x-header-btn link="{{ route('admin.collections.export', request()->query()) }}" btnText="{{ __('admin/collections.export_button') }}" iconName="download-01" iconType="line"></x-header-btn>
@endsection

@section('pageContent')
    <x-page-title titleText=" {{ __('admin/collections.index_title') }}"></x-page-title>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-metric.card
            :hasLink="false"
            iconName="library"
            title="{{ __('admin/collections.stats.total') }}"
            desc="{{ __('admin/collections.stats.total_desc') }}"
            value="{{ number_format($stats['total']) }}" />
        <x-metric.card
            :hasLink="false"
            iconName="global"
            title="{{ __('admin/collections.stats.public') }}"
            desc="{{ __('admin/collections.stats.public_desc') }}"
            value="{{ number_format($stats['public']) }}" />
        <x-metric.card
            :hasLink="false"
            iconName="lock"
            title="{{ __('admin/collections.stats.private') }}"
            desc="{{ __('admin/collections.stats.private_desc') }}"
            value="{{ number_format($stats['private']) }}" />
        <x-metric.card
            :hasLink="false"
            iconName="document-text"
            title="{{ __('admin/collections.stats.average_posts') }}"
            desc="{{ __('admin/collections.stats.average_posts_desc') }}"
            value="{{ number_format($stats['average_posts'], 1) }}" />
    </div>

    <x-table.table>
        <x-slot:filter>
            <form action="{{ route('admin.collections.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
                <input
                    type="search"
                    name="keyword"
                    value="{{ $filters['keyword'] }}"
                    placeholder="{{ __('admin/collections.filters.keyword') }}"
                    class="h-12 rounded-xl bg-input-pr px-4 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                <select name="status" class="h-12 rounded-xl bg-input-pr px-4 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                    <option value="all">{{ __('admin/collections.filters.all_statuses') }}</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>
                            {{ __('admin/collections.statuses.' . $status) }}
                        </option>
                    @endforeach
                </select>
                <select name="visibility" class="h-12 rounded-xl bg-input-pr px-4 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                    <option value="all">{{ __('admin/collections.filters.all_visibility') }}</option>
                    @foreach($visibilities as $visibility)
                        <option value="{{ $visibility->value }}" @selected($filters['visibility'] === $visibility->value)>
                            {{ __('admin/collections.visibilities.' . $visibility->value) }}
                        </option>
                    @endforeach
                </select>
                <select name="author" class="h-12 rounded-xl bg-input-pr px-4 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                    <option value="">{{ __('admin/collections.filters.all_authors') }}</option>
                    @foreach($authors as $author)
                        <option value="{{ $author->id }}" @selected($filters['author'] === $author->id)>
                            {{ $author->name }} · @{{ $author->username }}
                        </option>
                    @endforeach
                </select>
                <div>
                    <label class="block text-par-s text-lab-sc mb-1">{{ __('admin/collections.filters.from') }}</label>
                    <input type="date" name="from" value="{{ $filters['from'] }}" class="h-12 w-full rounded-xl bg-input-pr px-4 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                </div>
                <div>
                    <label class="block text-par-s text-lab-sc mb-1">{{ __('admin/collections.filters.to') }}</label>
                    <input type="date" name="to" value="{{ $filters['to'] }}" class="h-12 w-full rounded-xl bg-input-pr px-4 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                </div>
                <select name="sort" class="h-12 rounded-xl bg-input-pr px-4 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                    <option value="latest" @selected($filters['sort'] === 'latest')>{{ __('admin/collections.filters.sort_latest') }}</option>
                    <option value="posts" @selected($filters['sort'] === 'posts')>{{ __('admin/collections.filters.sort_posts') }}</option>
                    <option value="followers" @selected($filters['sort'] === 'followers')>{{ __('admin/collections.filters.sort_followers') }}</option>
                    <option value="featured" @selected($filters['sort'] === 'featured')>{{ __('admin/collections.filters.sort_featured') }}</option>
                </select>
                <div class="flex items-end gap-2">
                    <x-ui.buttons.pill size="sm" type="submit" btnText="{{ __('admin/collections.filters.apply') }}"></x-ui.buttons.pill>
                    <a href="{{ route('admin.collections.index') }}" class="inline-flex items-center h-12 px-5 rounded-full text-par-n text-lab-sc hover:text-brand-900">
                        {{ __('admin/collections.filters.clear') }}
                    </a>
                </div>
            </form>
        </x-slot:filter>
        <x-table.thead>
            <x-table.th>{{ __('admin/collections.table.collection') }}</x-table.th>
            <x-table.th>{{ __('admin/collections.table.author') }}</x-table.th>
            <x-table.th>{{ __('admin/collections.table.status') }}</x-table.th>
            <x-table.th>{{ __('admin/collections.table.visibility') }}</x-table.th>
            <x-table.th>{{ __('admin/collections.table.posts') }}</x-table.th>
            <x-table.th>{{ __('admin/collections.table.followers') }}</x-table.th>
            <x-table.th>{{ __('admin/collections.table.created_at') }}</x-table.th>
            <x-table.th>{{ __('labels.table.actions') }}</x-table.th>
        </x-table.thead>
        <x-table.tbody>
            @if($collections->isNotEmpty())
                @foreach($collections as $collection)
                    @include('admin::collections.index.parts.collection-item', ['collection' => $collection])
                @endforeach
            @else
                <x-table.empty colspan="8"></x-table.empty>
            @endif
        </x-table.tbody>
    </x-table.table>

    @unless($collections->isEmpty())
        <div class="mt-4">
            {{ $collections->onEachSide(1)->withQueryString()->links('pagination.index') }}
        </div>
    @endunless

    <div class="mt-8">
        <x-content>
            <x-entity.title title="{{ __('admin/collections.top_title') }}" caption="{{ __('admin/collections.top_caption') }}"></x-entity.title>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-par-s text-lab-sc border-b border-bord-tr">
                            <th class="py-3 pr-4">#</th>
                            <th class="py-3 pr-4">{{ __('admin/collections.table.collection') }}</th>
                            <th class="py-3 pr-4">{{ __('admin/collections.table.author') }}</th>
                            <th class="py-3 pr-4">{{ __('admin/collections.table.posts') }}</th>
                            <th class="py-3">{{ __('admin/collections.table.followers') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stats['top'] as $position => $collection)
                            <tr class="border-b border-bord-tr last:border-b-0 text-par-n text-lab-pr2">
                                <td class="py-3 pr-4">{{ $position + 1 }}</td>
                                <td class="py-3 pr-4">
                                    <a href="{{ route('admin.collections.show', $collection->id) }}" class="hover:underline">{{ $collection->title }}</a>
                                </td>
                                <td class="py-3 pr-4">{{ $collection->owner?->name ?: '#' . $collection->user_id }}</td>
                                <td class="py-3 pr-4">{{ $collection->actual_posts_count }}</td>
                                <td class="py-3">{{ $collection->followers_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-par-n text-lab-sc">{{ __('admin/collections.top_empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-content>
    </div>
@endsection
