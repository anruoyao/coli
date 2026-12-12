@php
    $tone = match ($status) {
        'published', 'approved', 'completed' => 'text-green-700 dark:text-green-300',
        'rejected', 'disqualified' => 'text-red-700 dark:text-red-300',
        'pending', 'submission', 'voting', 'judging' => 'text-amber-700 dark:text-amber-300',
        default => 'text-lab-sc',
    };
@endphp
<span class="{{ $tone }}">{{ __('events.'.$status) }}</span>
