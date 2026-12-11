@extends('adminLayout::index')

@section('pageContent')
    <x-page-title :titleText="__('admin/cosplay.merge')"></x-page-title>
    @include('admin::cosplay.nav')
    <x-content>
        <h2 class="mb-5 text-title-3 text-lab-pr">{{ $source->name }} → {{ $target?->name ?? __('admin/cosplay.select_target') }}</h2>
        @if($target)
            <dl class="grid grid-cols-2 gap-3 text-par-m text-lab-pr">
                <dt>{{ __('admin/cosplay.source_works') }}</dt><dd>{{ $impact['source_works'] }}</dd>
                <dt>{{ __('admin/cosplay.target_works') }}</dt><dd>{{ $impact['target_works'] }}</dd>
                @if($kind === 'series')<dt>{{ __('admin/cosplay.moved_characters') }}</dt><dd>{{ $impact['source_characters'] }}</dd>@endif
                <dt>{{ __('admin/cosplay.merged_aliases') }}</dt><dd class="break-words">{{ implode(' · ', $impact['aliases']) ?: '—' }}</dd>
            </dl>
            <form method="POST" action="{{ route('admin.cosplay.'.$kind.'.merge', $source->id) }}" class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="target_id" value="{{ $target->id }}">
                <label class="block text-par-m text-lab-pr"><input type="checkbox" name="confirmed" value="1" required> {{ __('admin/cosplay.confirm_merge') }}</label>
                <x-ui.buttons.pill type="submit" variant="danger" :btnText="__('admin/cosplay.merge')"></x-ui.buttons.pill>
            </form>
        @endif
        <form method="GET" class="my-6 flex gap-3">
            <input name="q" value="{{ request('q') }}" aria-label="{{ __('admin/cosplay.search') }}" placeholder="{{ __('admin/cosplay.search') }}" maxlength="255" class="h-12 rounded-xl bg-input-pr px-4 text-lab-pr">
            <x-ui.buttons.pill type="submit" size="sm" :btnText="__('admin/cosplay.filter')"></x-ui.buttons.pill>
        </form>
        <ul class="divide-y divide-bord-pr text-par-m">
            @forelse($targets as $item)
                <li class="py-3"><a class="text-brand-900 underline" href="{{ route('admin.cosplay.'.$kind.'.merge.preview', ['id' => $source->id, 'target_id' => $item->id]) }}">{{ $item->name }} · {{ $item->slug }}</a></li>
            @empty
                <li class="py-5 text-lab-sc">{{ __('admin/cosplay.empty') }}</li>
            @endforelse
        </ul>
        <div class="mt-5">{{ $targets->links('pagination.index') }}</div>
    </x-content>
@endsection
