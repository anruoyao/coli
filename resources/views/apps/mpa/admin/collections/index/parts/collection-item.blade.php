@php
    $displayStatus = $collection->status->value === 'archived' && data_get($collection->settings, 'moderation_action') === 'rejected'
        ? 'rejected'
        : $collection->status->value;
    $statusVariant = match($displayStatus) {
        'published' => 'success',
        'archived', 'rejected' => 'danger',
        default => 'warning',
    };
@endphp

<x-table.tr>
    <x-table.td variant="strong" weight="medium">
        <div class="flex items-center gap-3 max-w-64">
            <div class="size-10 rounded-lg overflow-hidden shrink-0 bg-fill-pr">
                @if($collection->cover?->thumbnail_url ?: $collection->cover?->source_url)
                    <img src="{{ $collection->cover->thumbnail_url ?: $collection->cover->source_url }}" alt="{{ $collection->title }}" class="size-full object-cover">
                @else
                    <div class="size-full flex-center text-lab-sc">#</div>
                @endif
            </div>
            <div class="min-w-0">
                <a href="{{ route('admin.collections.show', $collection->id) }}" class="block truncate hover:underline">{{ $collection->title }}</a>
                <span class="block text-par-s text-lab-sc truncate">#{{ $collection->id }} · {{ $collection->slug }}</span>
                @if(data_get($collection->settings, 'featured', false))
                    <x-badge variant="default">{{ __('admin/collections.featured') }}</x-badge>
                @endif
            </div>
        </div>
    </x-table.td>
    <x-table.td variant="muted">
        @if($collection->owner)
            <x-table.avatar :avatarSrc="$collection->owner->avatar_url" :name="$collection->owner->name" :link="route('admin.users.show', $collection->owner->id)" />
        @else
            #{{ $collection->user_id }}
        @endif
    </x-table.td>
    <x-table.td>
        <x-badge variant="{{ $statusVariant }}">{{ __('admin/collections.statuses.' . $displayStatus) }}</x-badge>
    </x-table.td>
    <x-table.td variant="muted">
        {{ __('admin/collections.visibilities.' . $collection->visibility->value) }}
    </x-table.td>
    <x-table.td variant="muted" :numeric="true">
        {{ $collection->actual_posts_count ?? $collection->posts_count }}
    </x-table.td>
    <x-table.td variant="muted" :numeric="true">
        {{ $collection->actual_followers_count ?? $collection->followers_count }}
    </x-table.td>
    <x-table.td variant="muted">
        {{ $collection->created_at?->format('Y-m-d H:i') }}
    </x-table.td>
    <x-table.td>
        <div class="flex justify-end">
            <a href="{{ route('admin.collections.show', $collection->id) }}">
                <x-ui.buttons.icon iconName="arrow-up-right" iconType="line"></x-ui.buttons.icon>
            </a>
        </div>
    </x-table.td>
</x-table.tr>
