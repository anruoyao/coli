@extends('adminLayout::index')

@section('pageContent')
    <x-page-title :titleText="__('admin/cosplay.works')"></x-page-title>
    @include('admin::cosplay.nav')
    <x-content>
        <form method="GET" class="mb-6 flex flex-wrap gap-3">
            <input name="q" value="{{ $filters['q'] ?? '' }}" aria-label="{{ __('admin/cosplay.search') }}" placeholder="{{ __('admin/cosplay.search') }}" class="h-12 rounded-xl bg-input-pr px-4 text-lab-pr">
            <select name="flagged" aria-label="{{ __('admin/cosplay.review') }}" class="h-12 rounded-xl bg-input-pr px-4 text-lab-pr">
                <option value="">{{ __('admin/cosplay.all_works') }}</option>
                <option value="1" @selected(($filters['flagged'] ?? '') === '1')>{{ __('admin/cosplay.flagged') }}</option>
                <option value="0" @selected(($filters['flagged'] ?? '') === '0')>{{ __('admin/cosplay.normal') }}</option>
            </select>
            <x-ui.buttons.pill type="submit" size="sm" :btnText="__('admin/cosplay.filter')"></x-ui.buttons.pill>
        </form>
        <div class="space-y-5">
            @forelse($works as $work)
                <article class="rounded-xl border border-bord-pr p-4 text-lab-pr">
                    <div class="flex flex-wrap gap-4 mb-3">
                        <a class="text-brand-900 underline" href="{{ route('admin.cosplay.works.show', $work->id) }}">{{ __('admin/cosplay.post') }} #{{ $work->post_id }}</a>
                        @if($work->post)<a class="text-brand-900 underline" href="{{ $work->post->url }}" target="_blank" rel="noopener">{{ __('admin/cosplay.view_post') }}</a>@endif
                        <span>{{ $work->character?->name ?? '—' }} · {{ $work->series?->name ?? '—' }}</span>
                    </div>
                    <p class="mb-3 text-par-s text-lab-sc">{{ Str::limit($work->post?->content, 180) }}</p>
                    <p class="mb-3 text-par-s text-lab-sc">{{ $work->costume_version }} · {{ $work->shooting_date?->toDateString() }} · {{ $work->location }}</p>
                    <form method="POST" action="{{ route('admin.cosplay.works.flag', $work->id) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <label>{{ __('admin/cosplay.review') }}
                            <select name="is_flagged" class="block mt-2 h-12 rounded-xl bg-input-pr px-4">
                                <option value="0" @selected(!$work->is_flagged)>{{ __('admin/cosplay.normal') }}</option>
                                <option value="1" @selected($work->is_flagged)>{{ __('admin/cosplay.flagged') }}</option>
                            </select>
                        </label>
                        <div class="flex-1 min-w-48"><x-form.text-input name="moderation_note" :labelText="__('admin/cosplay.note')" :value="$work->moderation_note" maxlength="1000"></x-form.text-input></div>
                        <x-ui.buttons.pill type="submit" size="sm" :btnText="__('admin/cosplay.save')"></x-ui.buttons.pill>
                    </form>
                </article>
            @empty
                <p class="py-8 text-center text-lab-sc">{{ __('admin/cosplay.empty') }}</p>
            @endforelse
        </div>
        <div class="mt-5">{{ $works->links('pagination.index') }}</div>
    </x-content>
@endsection
