@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="'#'.$tag->name" />
    <p class="text-lab-sc mb-6">{{ __('admin/tags.summary', ['posts' => $tag->posts_count, 'followers' => $tag->followers_count, 'recent' => $recent]) }}</p>
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <x-content>
            <form method="POST" action="{{ route('admin.tags.update', $tag->id) }}" class="space-y-5" onsubmit="return this.elements.status.value !== 'banned' || confirm(@js(__('admin/tags.ban_confirm')))">
                @csrf
                <x-form.text-input :asText="true" :labelText="__('admin/tags.description')" name="description" :value="old('description', $tag->description)" />
                <label class="block">{{ __('admin/tags.status') }}
                    <select name="status" class="block h-12 w-full rounded-xl bg-input-pr px-4 text-lab-pr">
                        @foreach(['active', 'banned'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $tag->status->value) === $status)>{{ __('admin/tags.'.$status) }}</option>
                        @endforeach
                    </select>
                </label>
                <input type="hidden" name="is_featured" value="0">
                <label class="flex gap-3 items-center"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $tag->is_featured))>{{ __('admin/tags.featured') }}</label>
                @foreach($errors->all() as $error)<p class="text-red-900" role="alert">{{ $error }}</p>@endforeach
                <x-ui.buttons.pill size="sm" type="submit" :btnText="__('admin/tags.save')" />
            </form>
        </x-content>
        <x-content>
            <h2 class="text-title-3 font-bold mb-3">{{ __('admin/tags.merge') }}</h2>
            <p class="text-lab-sc mb-4">{{ __('admin/tags.merge_description') }}</p>
            <form method="POST" action="{{ route('admin.tags.merge', $tag->id) }}" class="space-y-4" onsubmit="return confirm(@js(__('admin/tags.merge_confirm')))">
                @csrf
                <label class="block">{{ __('admin/tags.target') }}
                    <select name="target_id" required class="block h-12 w-full rounded-xl bg-input-pr px-4 text-lab-pr">
                        @foreach($targets as $target)<option value="{{ $target->id }}">#{{ $target->name }}</option>@endforeach
                    </select>
                </label>
                <x-ui.buttons.pill size="sm" type="submit" :disabled="$targets->isEmpty()" :btnText="__('admin/tags.merge')" />
            </form>
        </x-content>
    </div>
    <x-content class="mt-6">
        <h2 class="text-title-3 font-bold mb-3">{{ __('admin/tags.audit') }}</h2>
        @forelse($logs as $log)
            <details class="py-3 border-b border-bord-tr">
                <summary class="cursor-pointer">{{ $log->created_at->format('Y-m-d H:i:s') }} · {{ $log->admin?->username }} · {{ $log->action }}</summary>
                <pre class="whitespace-pre-wrap break-words text-par-s mt-2">{{ json_encode($log->changes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
            </details>
        @empty
            <p class="text-lab-sc">{{ __('admin/tags.no_audit') }}</p>
        @endforelse
    </x-content>
@endsection
