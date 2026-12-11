@if($entry->moderation_queued_at)
    <p class="mb-4 text-lab-sc">Awaiting moderation.</p>
@else
    <form method="POST" action="{{ route('admin.moderation.queue', [$kind, $entry->id]) }}" class="mb-4">
        @csrf
        <x-ui.buttons.pill type="submit" size="sm" btnText="Send to moderation" />
    </form>
@endif
