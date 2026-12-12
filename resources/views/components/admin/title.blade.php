@props(['titleText' => '', 'caption' => null, 'plain' => false, 'backButton' => true])

<div {{ $attributes->class(['admin-page-title', 'admin-glass' => ! $plain]) }}>
    <h1>{{ $titleText }}</h1>
    @if($caption)<p>{{ $caption }}</p>@endif
    {{ $slot }}
</div>
