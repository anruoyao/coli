@extends('adminLayout::index')

@section('pageContent')
    <x-page-title :titleText="__('admin/tags.title')" />
    <dl class="flex flex-wrap gap-x-8 gap-y-3 border-b border-bord-pr pb-4 mb-5">
        @foreach($stats as $key => $value)
            <div><dt class="text-par-s text-lab-sc">{{ __('admin/tags.'.$key) }}</dt><dd class="text-title-3 font-semibold tabular-nums">{{ number_format($value) }}</dd></div>
        @endforeach
    </dl>
    <x-table.table>
        <x-slot:filter>
            <form method="GET" action="{{ route('admin.tags.index') }}" class="flex flex-wrap gap-3">
                <input type="search" name="q" value="{{ $filters['q'] }}" aria-label="{{ __('admin/tags.search') }}" placeholder="{{ __('admin/tags.search') }}" class="h-12 rounded-xl bg-input-pr px-4 text-lab-pr">
                <select name="status" aria-label="{{ __('admin/tags.status') }}" class="h-12 rounded-xl bg-input-pr px-4 text-lab-pr">
                    <option value="">{{ __('admin/tags.all_statuses') }}</option>
                    @foreach(['active', 'banned'] as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('admin/tags.'.$status) }}</option>
                    @endforeach
                </select>
                <select name="sort" aria-label="{{ __('admin/tags.sort') }}" class="h-12 rounded-xl bg-input-pr px-4 text-lab-pr">
                    @foreach(['latest', 'posts', 'followers', 'featured', 'name'] as $sort)
                        <option value="{{ $sort }}" @selected($filters['sort'] === $sort)>{{ __('admin/tags.'.$sort) }}</option>
                    @endforeach
                </select>
                <x-ui.buttons.pill size="sm" type="submit" :btnText="__('admin/tags.apply')" />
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
    </x-table.table>
    <div class="mt-4">{{ $tags->onEachSide(1)->links('pagination.index') }}</div>
@endsection
