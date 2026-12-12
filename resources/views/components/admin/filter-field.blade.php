@props(['label', 'options' => null, 'value' => '', 'type' => 'text'])

@php($fieldId = $attributes->get('id', 'filter-'.$attributes->get('name')))
<div class="admin-filter-field" @if($options !== null || in_array($type, ['text', 'search'], true)) data-admin-glass="field" @endif>
    <label for="{{ $fieldId }}">{{ $label }}</label>
    @if($options !== null)
        <select id="{{ $fieldId }}" {{ $attributes->except('id')->class('admin-ops-input') }}>
            @foreach($options as $key => $option)
                <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $option }}</option>
            @endforeach
        </select>
    @else
        <input id="{{ $fieldId }}" type="{{ $type }}" value="{{ $value }}" {{ $attributes->except('id')->class('admin-ops-input') }}>
    @endif
</div>
