@props(['name'])

<svg {{ $attributes->class('admin-symbol') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('search') <circle cx="10.8" cy="10.8" r="5.8"/><path d="m15 15 4.4 4.4"/> @break
        @case('menu') <path d="M4.5 6.5h15v11h-15zM9 6.5v11"/> @break
        @case('close') <path d="m6 6 12 12M6 18 18 6"/> @break
        @case('chevron-down') <path d="m7 10 5 5 5-5"/> @break
        @case('chevron-right') <path d="m10 7 5 5-5 5"/> @break
        @case('arrow-right') <path d="M4 12h15m-6-6 6 6-6 6"/> @break
        @case('external') <path d="M7 17 17 7M8 7h9v9"/> @break
        @case('help') <circle cx="12" cy="12" r="8.5"/><path d="M9.8 9.7a2.25 2.25 0 1 1 3.4 1.95c-.9.48-1.2 1.1-1.2 1.85m0 2.5h.01"/> @break
        @case('clock') <circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 1.8"/> @break
        @case('calendar') <rect x="4" y="6" width="16" height="14" rx="2"/><path d="M8 4v4m8-4v4M4 10h16"/> @break
        @case('users') <path d="M3.5 19v-1.5a3.5 3.5 0 0 1 3.5-3.5h4a3.5 3.5 0 0 1 3.5 3.5V19m2-4.8a3.5 3.5 0 0 1 4 3.3V19"/><circle cx="9" cy="8" r="3"/><path d="M16 5.2a3 3 0 0 1 0 5.6"/> @break
        @case('user-add') <circle cx="9" cy="8" r="3"/><path d="M3.5 19v-1.5a3.5 3.5 0 0 1 3.5-3.5h4a3.5 3.5 0 0 1 3.5 3.5V19M18 8v6m-3-3h6"/> @break
        @case('pulse') <path d="M3 12h4l2.5-5.5 4 11 2.5-5.5h5"/> @break
        @case('wallet') <rect x="4" y="6" width="16" height="12" rx="2"/><path d="M4 10h16M7.5 14h3.5"/> @break
        @case('post') <path d="M5.5 4.5h13v15h-13zM9 9h6m-6 3h6m-6 3h4"/> @break
        @case('warning') <path d="M10.6 5.4a1.6 1.6 0 0 1 2.8 0l6.4 11.4a1.5 1.5 0 0 1-1.3 2.2h-13a1.5 1.5 0 0 1-1.3-2.2zM12 9v4m0 3h.01"/> @break
        @case('flag') <path d="M5 20V5m0 1c5-4 9 4 14 0v9c-5 4-9-4-14 0"/> @break
        @case('shield') <path d="m12 4 7 3v5c0 3.7-2.7 6.2-7 8-4.3-1.8-7-4.3-7-8V7zM9 11.8l2 2 4-4"/> @break
        @case('inbox') <path d="M4 13.5 7 6h10l3 7.5V19H4zM4 13.5h4.5l1.5 2h4l1.5-2H20"/> @break
    @endswitch
</svg>
