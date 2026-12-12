@extends('adminLayout::index')

@section('pageContent')
    <x-page-title :titleText="__('events.heading')" />
    @include('admin::events.errors')
    @foreach([['label' => 'heading', 'new' => 'new_event', 'route' => 'admin.events.', 'items' => $events],
        ['label' => 'contests', 'new' => 'new_contest', 'route' => 'admin.events.contests.', 'items' => $contests]] as $section)
        <section class="my-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-title-2 font-semibold">{{ __('events.'.$section['label']) }}</h2>
                <a class="text-brand-900 hover:underline" href="{{ route($section['route'].'create') }}">{{ __('events.'.$section['new']) }}</a>
            </div>
            <x-table.table>
                <x-table.thead>
                    <x-table.th>{{ __('events.title') }}</x-table.th>
                    <x-table.th>{{ __('events.status') }}</x-table.th>
                    <x-table.th>{{ __('events.start') }}</x-table.th>
                    <x-table.th>{{ __('labels.table.actions') }}</x-table.th>
                </x-table.thead>
                <x-table.tbody>
                    @forelse($section['items'] as $record)
                        <tr class="h-11 border-b border-bord-tr">
                            <td class="px-3">{{ $record->title }} <span class="text-lab-sc">{{ $record->event?->title }}</span></td>
                            <td class="px-3">@include('admin::events.status', ['status' => $record->status])</td>
                            <td class="px-3 tabular-nums">{{ $record->starts_at->copy()->setTimezone(config('app.timezone', 'UTC'))->format('Y-m-d H:i') }}</td>
                            <td class="px-3"><a class="text-brand-900 hover:underline" href="{{ route($section['route'].'edit', $record) }}">{{ __('events.edit') }}</a></td>
                        </tr>
                    @empty
                        <x-table.empty colspan="4" />
                    @endforelse
                </x-table.tbody>
            </x-table.table>
            {{ $section['items']->withQueryString()->links('pagination.index') }}
        </section>
    @endforeach
@endsection
