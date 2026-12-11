@extends('adminLayout::index')

@section('pageContent')
    <x-page-title :titleText="__('admin/cosplay.'.$kind)"></x-page-title>
    @include('admin::cosplay.nav')
    <x-content>
        <div class="flex justify-end mb-5"><a class="text-brand-900 underline" href="{{ route('admin.cosplay.'.$kind.'.create') }}">{{ __('admin/cosplay.create') }}</a></div>
        <form method="GET" class="flex flex-wrap gap-3 mb-6">
            <input name="q" value="{{ $filters['q'] ?? '' }}" aria-label="{{ __('admin/cosplay.search') }}" placeholder="{{ __('admin/cosplay.search') }}" class="h-12 rounded-xl bg-input-pr px-4 text-lab-pr">
            <select name="status" aria-label="{{ __('admin/cosplay.status') }}" class="h-12 rounded-xl bg-input-pr px-4 text-lab-pr">
                <option value="">{{ __('admin/cosplay.all_statuses') }}</option>
                @foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ __('admin/cosplay.'.$status->value) }}</option>@endforeach
            </select>
            @if($kind === 'characters')
                <select name="series_id" aria-label="{{ __('admin/cosplay.series') }}" class="h-12 rounded-xl bg-input-pr px-4 text-lab-pr">
                    <option value="">{{ __('admin/cosplay.all_series') }}</option>
                    @foreach($series as $item)<option value="{{ $item->id }}" @selected(($filters['series_id'] ?? '') == $item->id)>{{ $item->name }}</option>@endforeach
                </select>
            @endif
            <x-ui.buttons.pill type="submit" size="sm" :btnText="__('admin/cosplay.filter')"></x-ui.buttons.pill>
        </form>
        <form method="POST" action="{{ route('admin.cosplay.'.$kind.'.featured') }}">
            @csrf
            <p class="mb-4 text-par-s text-lab-sc">{{ __('admin/cosplay.featured_help') }}</p>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-par-m text-lab-pr">
                    <thead><tr class="border-b border-bord-pr">
                        <th class="p-3">{{ __('admin/cosplay.name') }}</th>
                        @if($kind === 'characters')<th class="p-3">{{ __('admin/cosplay.series') }}</th>@endif
                        <th class="p-3">{{ __('admin/cosplay.status') }}</th><th class="p-3">{{ __('admin/cosplay.works') }}</th>
                        <th class="p-3">{{ __('admin/cosplay.featured') }}</th><th class="p-3">{{ __('admin/cosplay.actions') }}</th>
                    </tr></thead>
                    <tbody>
                        @forelse($entries as $entry)
                            <tr class="border-b border-bord-tr">
                                <td class="p-3"><a class="text-brand-900" href="{{ route('admin.cosplay.'.$kind.'.edit', $entry->id) }}">{{ $entry->name }}</a><p class="text-par-s text-lab-sc">{{ implode(' · ', $entry->aliases ?? []) }}</p></td>
                                @if($kind === 'characters')<td class="p-3">{{ $entry->series?->name ?? '—' }}</td>@endif
                                <td class="p-3">{{ __('admin/cosplay.'.$entry->status->value) }}</td><td class="p-3">{{ $entry->works_count }}</td>
                                <td class="p-3"><input type="number" min="0" max="1000000" name="positions[{{ $entry->id }}]" value="{{ old('positions.'.$entry->id, $entry->featured_order) }}" aria-label="{{ __('admin/cosplay.featured') }} {{ $entry->name }}" class="h-10 w-24 rounded-lg bg-input-pr px-3"></td>
                                <td class="p-3"><a class="text-brand-900 underline" href="{{ route('admin.cosplay.'.$kind.'.merge.preview', $entry->id) }}">{{ __('admin/cosplay.merge') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-8 text-center text-lab-sc">{{ __('admin/cosplay.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($entries->isNotEmpty())<div class="mt-5 flex justify-end"><x-ui.buttons.pill type="submit" size="sm" :btnText="__('admin/cosplay.save_order')"></x-ui.buttons.pill></div>@endif
        </form>
        <div class="mt-5">{{ $entries->links('pagination.index') }}</div>
    </x-content>
@endsection
