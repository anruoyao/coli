@if($entry->moderation_queued_at)
    <p class="mb-4 text-lab-sc">{{ __('admin/moderation.enqueue.pending') }}</p>
@else
    <form method="POST" action="{{ route('admin.moderation.queue', [$kind, $entry->id]) }}" class="mb-4">
        @csrf
        <x-ui.buttons.pill type="submit" size="sm" :btnText="__('admin/moderation.enqueue.action')" />
    </form>
@endif
