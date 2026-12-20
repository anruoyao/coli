@extends('adminLayout::index')

@section('headerButtons')
    <x-header-btn link="{{ route('admin.collections.export', request()->query()) }}" btnText="{{ __('admin/collections.export_button') }}" iconName="download-01" iconType="line"></x-header-btn>
@endsection

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/collections.index_title') }}"></x-admin.title>

    <dl class="admin-panel admin-queue-summary mb-4" aria-label="{{ __('admin/collections.stats.summary') }}">
        <div><dt>{{ __('admin/collections.stats.total') }}</dt><dd>{{ number_format($stats['total']) }}</dd></div>
        <div><dt>{{ __('admin/collections.stats.public') }}</dt><dd>{{ number_format($stats['public']) }}</dd></div>
        <div><dt>{{ __('admin/collections.stats.private') }}</dt><dd>{{ number_format($stats['private']) }}</dd></div>
        <div><dt>{{ __('admin/collections.stats.average_posts') }}</dt><dd>{{ number_format($stats['average_posts'], 1) }}</dd></div>
    </dl>

    <x-admin.table>
        <x-slot:filter>
            <form action="{{ route('admin.collections.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
                <x-admin.filter-field :label="__('admin/collections.filters.keyword')" name="keyword" type="search" :value="$filters['keyword']" />
                <x-admin.filter-field :label="__('admin/collections.filters.all_statuses')" name="status" :value="$filters['status']"
                    :options="['all' => __('admin/collections.filters.all_statuses')] + collect($statuses)->mapWithKeys(fn ($status) => [$status => __('admin/collections.statuses.'.$status)])->all()" />
                <x-admin.filter-field :label="__('admin/collections.filters.all_visibility')" name="visibility" :value="$filters['visibility']"
                    :options="['all' => __('admin/collections.filters.all_visibility')] + collect($visibilities)->mapWithKeys(fn ($visibility) => [$visibility->value => __('admin/collections.visibilities.'.$visibility->value)])->all()" />
                <x-admin.filter-field :label="__('admin/collections.filters.all_authors')" name="author" :value="$filters['author']"
                    :options="['' => __('admin/collections.filters.all_authors')] + $authors->mapWithKeys(fn ($author) => [$author->id => $author->name.' · @'.$author->username])->all()" />
                <x-admin.filter-field :label="__('admin/collections.filters.from')" name="from" type="date" :value="$filters['from']" />
                <x-admin.filter-field :label="__('admin/collections.filters.to')" name="to" type="date" :value="$filters['to']" />
                <x-admin.filter-field :label="__('admin/collections.filters.sort_latest')" name="sort" :value="$filters['sort']"
                    :options="collect(['latest', 'posts', 'followers', 'featured'])->mapWithKeys(fn ($sort) => [$sort => __('admin/collections.filters.sort_'.$sort)])->all()" />
                <div class="flex items-end gap-2">
                    <x-admin.button type="submit" variant="primary">{{ __('admin/collections.filters.apply') }}</x-admin.button>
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
    </x-admin.table>

    @unless($collections->isEmpty())
        <div class="mt-4">
            {{ $collections->onEachSide(1)->withQueryString()->links('components.admin.pagination') }}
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
