@php
    $tone = match ($status) {
        'published', 'approved', 'completed' => 'success',
        'rejected', 'disqualified' => 'danger',
        'pending', 'submission', 'voting', 'judging' => 'warning',
        default => '',
    };
@endphp
<span class="admin-badge" data-tone="{{ $tone }}">{{ __('events.'.$status) }}</span>
