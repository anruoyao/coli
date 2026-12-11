@extends('adminLayout::index')

@section('pageContent')
    <x-page-title :titleText="__('admin/cosplay.post').' #'.$work->post_id"></x-page-title>
    @include('admin::cosplay.nav')
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <x-content>
            <h2 class="mb-4 text-title-3 text-lab-pr">{{ $work->character?->name ?? '—' }} · {{ $work->series?->name ?? '—' }}</h2>
            <dl class="grid grid-cols-2 gap-3 text-par-m text-lab-pr">
                <dt>{{ __('api/cosplay.costume') }}</dt><dd>{{ $work->costume_version ?? '—' }}</dd>
                <dt>{{ __('api/cosplay.date') }}</dt><dd>{{ $work->shooting_date?->toDateString() ?? '—' }}</dd>
                <dt>{{ __('api/cosplay.location') }}</dt><dd>{{ $work->location ?? '—' }}</dd>
                <dt>{{ __('admin/cosplay.review') }}</dt><dd>{{ __('admin/cosplay.'.($work->is_flagged ? 'flagged' : 'normal')) }}</dd>
                @if($work->moderation_note)<dt>{{ __('admin/cosplay.note') }}</dt><dd>{{ $work->moderation_note }}</dd>@endif
            </dl>
            @if($work->credits)
                <h3 class="mt-6 mb-3 text-par-m font-semibold text-lab-pr">{{ __('api/cosplay.credits') }}</h3>
                <ul class="space-y-2 text-par-s text-lab-sc">
                    @foreach($work->credits as $credit)<li>{{ $credit['role'] }} · {{ $credit['name'] ?? '#' . ($credit['user_id'] ?? '') }}</li>@endforeach
                </ul>
            @endif
        </x-content>
        <x-content>
            @if($work->post)
                <p class="mb-3 text-par-s text-lab-sc">{{ $work->post->user?->name }} · {{ $work->post->status->value }}</p>
                <p class="whitespace-pre-wrap break-words text-par-m text-lab-pr">{{ $work->post->content }}</p>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    @foreach($work->post->media as $media)
                        @if($media->type->isImage() || $media->type->isGif())
                            <a href="{{ $media->source_url }}" target="_blank" rel="noopener"><img loading="lazy" src="{{ $media->source_url }}" alt="" class="w-full rounded-xl object-cover"></a>
                        @elseif($media->source_url)
                            <a href="{{ $media->source_url }}" target="_blank" rel="noopener" class="text-brand-900 underline">{{ $media->type->value }} #{{ $media->id }}</a>
                        @endif
                    @endforeach
                </div>
                <a href="{{ $work->post->url }}" target="_blank" rel="noopener" class="inline-block mt-5 text-brand-900 underline">{{ __('admin/cosplay.view_post') }}</a>
            @else
                <p class="text-par-m text-lab-sc">{{ __('admin/cosplay.empty') }}</p>
            @endif
        </x-content>
    </div>
@endsection
