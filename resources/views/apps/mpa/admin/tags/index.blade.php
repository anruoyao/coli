@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/tags.title')" />
    <dl class="admin-panel admin-queue-summary mb-4">
        @foreach($stats as $key => $value)
            <div><dt class="text-par-s text-lab-sc">{{ __('admin/tags.'.$key) }}</dt><dd class="text-title-3 font-semibold tabular-nums">{{ number_format($value) }}</dd></div>
        @endforeach
    </dl>
    <x-admin.table>
        <x-slot:filter>
            <form method="GET" action="{{ route('admin.tags.index') }}" class="flex flex-wrap gap-3">
                <x-admin.filter-field :label="__('admin/tags.search')" name="q" type="search" :value="$filters['q']" />
                <x-admin.filter-field :label="__('admin/tags.status')" name="status" :value="$filters['status']"
                    :options="['' => __('admin/tags.all_statuses'), 'active' => __('admin/tags.active'), 'banned' => __('admin/tags.banned')]" />
                <x-admin.filter-field :label="__('admin/tags.sort')" name="sort" :value="$filters['sort']"
                    :options="collect(['latest', 'posts', 'followers', 'featured', 'name'])->mapWithKeys(fn ($key) => [$key => __('admin/tags.'.$key)])->all()" />
                <x-admin.button type="submit" variant="primary">{{ __('admin/tags.apply') }}</x-admin.button>
            </form>
        </x-slot:filter>
        <x-table.thead>
            @foreach(['name', 'status', 'posts', 'followers', 'featured', 'actions'] as $column)
                <x-table.th>{{ __('admin/tags.'.$column) }}</x-table.th>
            @endforeach
        </x-table.thead>
        <x-table.tbody>
            @forelse($tags as $tag)
                <tr class="border-b border-bord-tr">
                    <td class="px-4 py-2"><a href="{{ route('admin.tags.show', $tag->id) }}" class="text-brand-900">#{{ $tag->name }}</a><p class="text-par-s text-lab-sc">{{ $tag->slug }}</p></td>
                    <td class="px-4 py-2">{{ __('admin/tags.'.$tag->status->value) }}</td>
                    <td class="px-4 py-2">{{ number_format($tag->posts_count) }}</td>
                    <td class="px-4 py-2">{{ number_format($tag->followers_count) }}</td>
                    <td class="px-4 py-2">{{ $tag->is_featured ? __('admin/tags.yes') : '—' }}</td>
                    <td class="px-4 py-2"><a href="{{ route('admin.tags.show', $tag->id) }}" class="text-brand-900">{{ __('admin/tags.manage') }}</a></td>
                </tr>
            @empty
                <x-table.empty colspan="6" />
            @endforelse
        </x-table.tbody>
    </x-admin.table>
    <div class="mt-4">{{ $tags->onEachSide(1)->links('components.admin.pagination') }}</div>
@endsection
