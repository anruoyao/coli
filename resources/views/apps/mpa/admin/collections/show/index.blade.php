@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ $collection->title }}"></x-admin.title>
    @include('admin::operations.enqueue', ['kind' => 'collection', 'entry' => $collection])

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <x-content>
                <x-entity.title title="{{ __('admin/collections.edit.basic_title') }}" caption="#{{ $collection->id }} · {{ $collection->slug }}"></x-entity.title>
                <form action="{{ route('admin.collections.update', $collection->id) }}" method="POST" enctype="multipart/form-data" class="mt-6">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2">
                            <x-form.text-input
                                labelText="{{ __('admin/collections.form.title') }}"
                                name="title"
                                value="{{ old('title', $collection->title) }}"
                                placeholder="{{ __('admin/collections.form.title_placeholder') }}">
                            </x-form.text-input>
                        </div>
                        <div class="md:col-span-2">
                            <x-form.text-input
                                :asText="true"
                                labelText="{{ __('admin/collections.form.description') }}"
                                name="description"
                                :value="old('description', $collection->description)"
                                placeholder="{{ __('admin/collections.form.description_placeholder') }}">
                            </x-form.text-input>
                        </div>
                        <div>
                            <x-form.label>{{ __('admin/collections.form.visibility') }}</x-form.label>
                            <select name="visibility" class="h-12 w-full rounded-xl bg-input-pr px-4 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                                @foreach($visibilities as $visibility)
                                    <option value="{{ $visibility->value }}" @selected(old('visibility', $collection->visibility->value) === $visibility->value)>
                                        {{ __('admin/collections.visibilities.' . $visibility->value) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('visibility')<x-form.valerr>{{ $message }}</x-form.valerr>@enderror
                        </div>
                        <div>
                            <x-form.file
                                name="cover"
                                labelText="{{ __('admin/collections.form.cover') }}"
                                :previewImage="$collection->cover?->source_url"
                                accept="image/*">
                            </x-form.file>
                            <p class="text-par-s text-lab-sc mt-2">{{ __('admin/collections.form.cover_helper') }}</p>
                        </div>
                    </div>

                    <div class="mt-8">
                        <x-entity.title title="{{ __('admin/collections.form.seo_title') }}"></x-entity.title>
                    </div>
                    <div class="grid grid-cols-1 gap-6 mt-5">
                        <x-form.text-input
                            labelText="{{ __('admin/collections.form.seo_title') }}"
                            name="seo_title"
                            value="{{ old('seo_title', $collection->seo_title) }}">
                        </x-form.text-input>
                        <x-form.text-input
                            :asText="true"
                            labelText="{{ __('admin/collections.form.seo_description') }}"
                            name="seo_description"
                            :value="old('seo_description', $collection->seo_description)">
                        </x-form.text-input>
                        <x-form.text-input
                            labelText="{{ __('admin/collections.form.seo_keywords') }}"
                            name="seo_keywords"
                            value="{{ old('seo_keywords', $collection->seo_keywords) }}"
                            placeholder="{{ __('admin/collections.form.seo_keywords_placeholder') }}">
                        </x-form.text-input>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <x-ui.buttons.pill size="sm" type="submit" btnText="{{ __('admin/collections.form.save') }}"></x-ui.buttons.pill>
                    </div>
                </form>
            </x-content>

            <x-content>
                <x-entity.title title="{{ __('admin/collections.posts.title') }}" caption="{{ __('admin/collections.posts.caption', ['count' => $posts->count()]) }}"></x-entity.title>
                @if($posts->isNotEmpty())
                    <form action="{{ route('admin.collections.posts.reorder', $collection->id) }}" method="POST" class="mt-5">
                        @csrf
                        <div class="space-y-3">
                            @foreach($posts as $post)
                                <div class="flex items-center gap-3 rounded-xl border border-bord-tr p-3">
                                    <div class="size-8 rounded-lg bg-fill-pr flex-center text-par-s text-lab-sc shrink-0">{{ $loop->iteration }}</div>
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('admin.posts.show', $post->id) }}" class="block truncate text-par-m text-lab-pr2 hover:underline">
                                            {{ $post->content !== '' ? truncate_text($post->content, 80) : __('admin/collections.posts.empty_content') }}
                                        </a>
                                        <span class="block text-par-s text-lab-sc">{{ $post->user?->name ?: '#' . $post->user_id }} · #{{ $post->id }}</span>
                                    </div>
                                    <input type="number" min="0" name="positions[{{ $post->id }}]" value="{{ $loop->index }}" aria-label="{{ __('admin/collections.posts.position') }}" class="w-20 h-10 rounded-lg bg-input-pr px-3 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                                    <button type="submit" formaction="{{ route('admin.collections.posts.remove', [$collection->id, $post->id]) }}" class="text-par-s text-red-900 hover:underline" onclick="return confirm('{{ __('admin/collections.posts.remove_confirm') }}')">
                                        {{ __('admin/collections.posts.remove') }}
                                    </button>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-5 flex justify-end">
                            <x-ui.buttons.pill size="sm" type="submit" btnText="{{ __('admin/collections.posts.save_order') }}"></x-ui.buttons.pill>
                        </div>
                    </form>
                @else
                    <p class="mt-5 text-par-m text-lab-sc">{{ __('admin/collections.posts.empty') }}</p>
                @endif
            </x-content>
        </div>

        <div class="space-y-6">
            <x-content>
                <x-entity.title title="{{ __('admin/collections.about_title') }}"></x-entity.title>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-fill-fv p-4">
                        <span class="block text-par-s text-lab-sc">{{ __('admin/collections.stats.status') }}</span>
                        <span class="block mt-1 text-par-m text-lab-pr2 font-medium">{{ __('admin/collections.statuses.' . ($collection->status->value === 'archived' && $collection->moderation_rejected_at ? 'rejected' : $collection->status->value)) }}</span>
                    </div>
                    <div class="rounded-xl bg-fill-fv p-4">
                        <span class="block text-par-s text-lab-sc">{{ __('admin/collections.stats.visibility') }}</span>
                        <span class="block mt-1 text-par-m text-lab-pr2 font-medium">{{ __('admin/collections.visibilities.' . $collection->visibility->value) }}</span>
                    </div>
                    <div class="rounded-xl bg-fill-fv p-4">
                        <span class="block text-par-s text-lab-sc">{{ __('admin/collections.stats.posts') }}</span>
                        <span class="block mt-1 text-title-3 text-lab-pr2 font-bold">{{ $posts->count() }}</span>
                    </div>
                    <div class="rounded-xl bg-fill-fv p-4">
                        <span class="block text-par-s text-lab-sc">{{ __('admin/collections.stats.followers') }}</span>
                        <span class="block mt-1 text-title-3 text-lab-pr2 font-bold">{{ $collection->followers_count }}</span>
                    </div>
                </div>
                <div class="mt-5 text-par-s text-lab-sc">
                    <p>{{ __('admin/collections.about.owner') }} {{ $collection->owner?->name ?: '#' . $collection->user_id }}</p>
                    <p class="mt-1">{{ __('admin/collections.about.created') }} {{ $collection->created_at?->format('Y-m-d H:i:s') }}</p>
                    @if($collection->published_at)
                        <p class="mt-1">{{ __('admin/collections.about.published') }} {{ $collection->published_at->format('Y-m-d H:i:s') }}</p>
                    @endif
                    @if(data_get($collection->settings, 'moderation_reason'))
                        <p class="mt-3 text-red-900">{{ __('admin/collections.about.moderation_reason') }} {{ data_get($collection->settings, 'moderation_reason') }}</p>
                    @endif
                </div>
            </x-content>

            <x-content>
                <x-entity.title title="{{ __('admin/collections.moderation.title') }}"></x-entity.title>
                <p class="mt-3 text-par-s text-lab-sc">{{ __('admin/collections.moderation.helper') }}</p>
                <form action="{{ route('admin.collections.approve', $collection->id) }}" method="POST" class="mt-5">
                    @csrf
                    <x-form.text-input
                        :asText="true"
                        labelText="{{ __('admin/collections.moderation.reason') }}"
                        name="reason"
                        :value="old('reason')"
                        placeholder="{{ __('admin/collections.moderation.approve_placeholder') }}">
                    </x-form.text-input>
                    <div class="mt-3">
                        <x-ui.buttons.pill size="sm" type="submit" btnText="{{ __('admin/collections.moderation.approve') }}"></x-ui.buttons.pill>
                    </div>
                </form>
                <form action="{{ route('admin.collections.reject', $collection->id) }}" method="POST" class="mt-5 pt-5 border-t border-bord-tr">
                    @csrf
                    <x-form.text-input
                        :asText="true"
                        labelText="{{ __('admin/collections.moderation.reason_required') }}"
                        name="reason"
                        :value="old('reason')"
                        placeholder="{{ __('admin/collections.moderation.reject_placeholder') }}">
                    </x-form.text-input>
                    <div class="mt-3">
                        <x-ui.buttons.pill size="sm" type="submit" variant="danger" btnText="{{ __('admin/collections.moderation.reject') }}"></x-ui.buttons.pill>
                    </div>
                </form>
                <div class="mt-5 pt-5 border-t border-bord-tr flex flex-wrap gap-2">
                    @if($collection->status === \App\Enums\Collection\CollectionStatus::PUBLISHED)
                        <form action="{{ route('admin.collections.unpublish', $collection->id) }}" method="POST">
                            @csrf
                            <x-ui.buttons.pill size="xs" type="submit" variant="outline" btnText="{{ __('admin/collections.moderation.unpublish') }}"></x-ui.buttons.pill>
                        </form>
                    @elseif(!$collection->moderation_rejected_at)
                        <form action="{{ route('admin.collections.publish', $collection->id) }}" method="POST">
                            @csrf
                            <x-ui.buttons.pill size="xs" type="submit" variant="outline" btnText="{{ __('admin/collections.moderation.publish') }}"></x-ui.buttons.pill>
                        </form>
                    @endif
                </div>
            </x-content>

            <x-content>
                <x-entity.title title="{{ __('admin/collections.featured.title') }}"></x-entity.title>
                <form action="{{ route('admin.collections.featured', $collection->id) }}" method="POST" class="mt-5">
                    @csrf
                    <input type="hidden" name="featured" value="0">
                    <label class="flex items-center gap-3 text-par-m text-lab-pr2">
                        <input type="checkbox" name="featured" value="1" @checked(data_get($collection->settings, 'featured', false))>
                        {{ __('admin/collections.featured.enabled') }}
                    </label>
                    <div class="mt-4">
                        <x-form.text-input
                            labelText="{{ __('admin/collections.featured.order') }}"
                            name="featured_order"
                            inputType="number"
                            value="{{ data_get($collection->settings, 'featured_order', 0) }}">
                        </x-form.text-input>
                    </div>
                    <div class="mt-4">
                        <x-ui.buttons.pill size="sm" type="submit" btnText="{{ __('admin/collections.featured.save') }}"></x-ui.buttons.pill>
                    </div>
                </form>
            </x-content>

            <x-content>
                <x-entity.title title="{{ __('admin/collections.merge.title') }}"></x-entity.title>
                <p class="mt-3 text-par-s text-lab-sc">{{ __('admin/collections.merge.helper') }}</p>
                <form action="{{ route('admin.collections.merge', $collection->id) }}" method="POST" class="mt-5">
                    @csrf
                    <label class="block text-par-m font-bold text-lab-pr2 mb-2">{{ __('admin/collections.merge.target') }}</label>
                    <select name="target_collection_id" class="h-12 w-full rounded-xl bg-input-pr px-4 text-par-m text-lab-pr outline-hidden border-2 border-transparent focus:border-brand-900">
                        @foreach($otherCollections as $otherCollection)
                            <option value="{{ $otherCollection->id }}">{{ $otherCollection->title }} · #{{ $otherCollection->id }}</option>
                        @endforeach
                    </select>
                    <div class="mt-4">
                        <x-form.text-input
                            :asText="true"
                            labelText="{{ __('admin/collections.merge.reason') }}"
                            name="reason"
                            placeholder="{{ __('admin/collections.merge.reason_placeholder') }}">
                        </x-form.text-input>
                    </div>
                    <div class="mt-4">
                        <x-ui.buttons.pill size="sm" type="submit" variant="outline" btnText="{{ __('admin/collections.merge.submit') }}" onclick="return confirm('{{ __('admin/collections.merge.confirm') }}')"></x-ui.buttons.pill>
                    </div>
                </form>
            </x-content>

            <x-content>
                <x-entity.title title="{{ __('admin/collections.danger.title') }}"></x-entity.title>
                <p class="mt-3 text-par-s text-lab-sc">{{ __('admin/collections.danger.helper') }}</p>
                <form action="{{ route('admin.collections.destroy', $collection->id) }}" method="POST" class="mt-5" onsubmit="return confirm('{{ __('admin/collections.danger.confirm') }}')">
                    @csrf
                    <x-ui.buttons.pill size="sm" type="submit" variant="danger" btnText="{{ __('admin/collections.danger.delete') }}"></x-ui.buttons.pill>
                </form>
            </x-content>
        </div>
    </div>
@endsection
