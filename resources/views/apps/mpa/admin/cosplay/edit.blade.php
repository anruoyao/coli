@extends('adminLayout::index')

@section('pageContent')
    <x-page-title :titleText="$entry->name ?: __('admin/cosplay.create')"></x-page-title>
    @include('admin::cosplay.nav')
    <x-content>
        <form method="POST" action="{{ $entry->exists ? route('admin.cosplay.'.$kind.'.update', $entry->id) : route('admin.cosplay.'.$kind.'.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @csrf
            <x-form.text-input name="name" :labelText="__('admin/cosplay.name')" :value="old('name', $entry->name)" required maxlength="255"></x-form.text-input>
            <x-form.text-input name="slug" labelText="Slug" :value="old('slug', $entry->slug)" maxlength="200"></x-form.text-input>
            <div class="md:col-span-2"><x-form.text-input name="alias_text" :asText="true" :labelText="__('admin/cosplay.aliases')" :value="old('alias_text', implode(PHP_EOL, $entry->aliases ?? []))" :placeholder="__('admin/cosplay.aliases_help')"></x-form.text-input></div>
            <div class="md:col-span-2"><x-form.text-input name="description" :asText="true" :labelText="__('admin/cosplay.description')" :value="old('description', $entry->description)" maxlength="10000"></x-form.text-input></div>
            <label class="text-par-m text-lab-pr">{{ __('admin/cosplay.status') }}
                <select name="status" class="mt-2 block w-full h-12 rounded-xl bg-input-pr px-4">
                    @foreach($statuses as $status)<option value="{{ $status->value }}" @selected(old('status', $entry->status->value) === $status->value)>{{ __('admin/cosplay.'.$status->value) }}</option>@endforeach
                </select>
            </label>
            @if($kind === 'characters')
                <label class="text-par-m text-lab-pr">{{ __('admin/cosplay.series') }}
                    <select name="series_id" class="mt-2 block w-full h-12 rounded-xl bg-input-pr px-4">
                        <option value="">{{ __('admin/cosplay.none') }}</option>
                        @foreach($series as $item)<option value="{{ $item->id }}" @selected(old('series_id', $entry->series_id) == $item->id)>{{ $item->name }}</option>@endforeach
                    </select>
                </label>
            @endif
            <x-form.text-input name="featured_order" inputType="number" min="0" max="1000000" :labelText="__('admin/cosplay.featured')" :value="old('featured_order', $entry->featured_order)"></x-form.text-input>
            <fieldset class="md:col-span-2">
                <legend class="mb-3 text-par-m text-lab-pr">{{ __('admin/cosplay.image') }}</legend>
                @php($imageField = $kind === 'characters' ? 'avatar_media_id' : 'cover_media_id')
                @php($currentImage = $kind === 'characters' ? $entry->avatar : $entry->cover)
                <div class="flex flex-wrap gap-4 mb-3">
                    <label class="text-lab-pr"><input type="radio" name="{{ $imageField }}" value="" @checked(!old($imageField, $entry->{$imageField}))> {{ __('admin/cosplay.none') }}</label>
                    @if($entry->{$imageField})
                        <label class="text-lab-pr"><input type="radio" name="{{ $imageField }}" value="{{ $entry->{$imageField} }}" @checked(old($imageField, $entry->{$imageField}) == $entry->{$imageField})> {{ __('admin/cosplay.current_image') }}
                            @if($currentImage)<img src="{{ $currentImage->source_url }}" alt="" class="mt-2 size-24 object-cover rounded-xl">@endif
                        </label>
                    @endif
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
                    @foreach($images as $image)
                        @if($image->id != $entry->{$imageField})
                            <label class="rounded-xl border border-bord-pr p-2 text-lab-pr">
                                <img loading="lazy" src="{{ $image->source_url }}" alt="" class="aspect-square w-full object-cover rounded-lg mb-2">
                                <input type="radio" name="{{ $imageField }}" value="{{ $image->id }}" @checked(old($imageField, $entry->{$imageField}) == $image->id)> #{{ $image->id }}
                            </label>
                        @endif
                    @endforeach
                </div>
                <p class="mt-3 text-par-s text-lab-sc">{{ __('admin/cosplay.image_help') }}</p>
                <div class="mt-3">{{ $images->links('pagination.index') }}</div>
            </fieldset>
            @foreach(['seo_title', 'seo_description', 'seo_keywords'] as $field)
                <x-form.text-input :name="$field" :labelText="__('admin/cosplay.'.$field)" :value="old($field, $entry->{$field})" maxlength="255"></x-form.text-input>
            @endforeach
            <div class="md:col-span-2 flex justify-end"><x-ui.buttons.pill type="submit" :btnText="__('admin/cosplay.save')"></x-ui.buttons.pill></div>
        </form>
        <form method="GET" class="flex flex-wrap gap-3 mt-6">
            <x-form.text-input name="media_post" inputType="number" min="1" :labelText="__('admin/cosplay.media_post')" :value="request('media_post')"></x-form.text-input>
            <div class="self-end"><x-ui.buttons.pill type="submit" :btnText="__('admin/cosplay.find_images')"></x-ui.buttons.pill></div>
        </form>
        @if($entry->exists)<a class="mt-6 inline-block text-brand-900 underline" href="{{ route('admin.cosplay.'.$kind.'.merge.preview', $entry->id) }}">{{ __('admin/cosplay.merge') }}</a>@endif
    </x-content>
@endsection
