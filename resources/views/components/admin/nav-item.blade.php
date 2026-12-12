@props(['href', 'iconName', 'iconType' => 'solar', 'text', 'current' => false, 'trailingIcon' => false, 'trailingIconName' => 'arrow-up-right', 'trailingIconType' => 'line'])

<a href="{{ $href }}" {{ $attributes->class(['admin-nav-item']) }} @if($current) aria-current="page" @endif>
    <span aria-hidden="true" class="admin-nav-icon"><x-ui-icon :type="$iconType" :name="$iconName" /></span>
    <span>{{ $text }}</span>
    @if($trailingIcon)
        <span aria-hidden="true" class="admin-nav-trailing"><x-ui-icon :type="$trailingIconType" :name="$trailingIconName" /></span>
    @endif
</a>
