@php($entry = $data['entry'])
<h1>{{ $entry->name }}</h1>
@if($entry->aliases)<p class="muted">{{ implode(' · ', $entry->aliases) }}</p>@endif
@if($seo->image)<img class="preview" src="{{ $seo->image }}" alt="{{ $entry->name }}" style="max-width:100%;max-height:420px">@endif
@if($entry->description)<p class="bio" style="white-space:pre-wrap">{{ $entry->description }}</p>@endif
@if($data['kind'] === 'characters' && $entry->series?->status === \App\Enums\Cosplay\EntryStatus::ACTIVE)
    <p><a href="{{ url('series/'.$entry->series->slug) }}">{{ $entry->series->name }}</a></p>
@endif
<h2>{{ __('api/cosplay.characters') }}</h2>
@forelse($data['characters'] as $character)
    <a class="pill" href="{{ url('characters/'.$character->slug) }}">{{ $character->name }}</a>
@empty
    <p class="muted">{{ __('api/cosplay.empty') }}</p>
@endforelse
