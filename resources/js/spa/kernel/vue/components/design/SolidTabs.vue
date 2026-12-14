<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useAttrs, watch } from 'vue';
import { GlassTabs } from '@glass/glass-tabs';
import { mountGlassIsland } from '@/kernel/services/liquid-glass/islands.js';

defineOptions({ inheritAttrs: false });

const props = defineProps({
    label: { type: String, default: 'Tabs' },
    options: { type: Array, default: () => [] },
    size: { type: String, default: 'lg' },
    vertical: Boolean,
    disabled: Boolean
});
const selected = defineModel();
const attrs = useAttrs();
const host = ref(null);
let island;

const className = computed(() => {
    const supplied = attrs.class;
    const classes = Array.isArray(supplied) ? supplied.join(' ') : supplied;
    return ['ios-tabs', classes].filter(Boolean).join(' ');
});

const normalizedOptions = computed(() => props.options.map(option => ({
    value: String(option.value),
    label: option.label,
    'aria-label': option['aria-label'] || undefined,
    disabled: Boolean(props.disabled || option.disabled)
})));

function selectedValue() {
    return selected.value === null || selected.value === undefined ? null : String(selected.value);
}

function originalValue(value) {
    return props.options.find(option => String(option.value) === value)?.value ?? value;
}

function sync() {
    if (!host.value) return;

    const nextProps = {
        options: normalizedOptions.value,
        value: selectedValue(),
        onValueChange: value => {
            selected.value = originalValue(value);
        },
        'aria-label': props.label,
        orientation: props.vertical ? 'vertical' : 'horizontal',
        size: ['sm', 'md', 'lg'].includes(props.size) ? props.size : 'lg',
        disabled: props.disabled,
        highlightClassName: 'bg-white',
        className: className.value
    };

    if (!island) island = mountGlassIsland(host.value, GlassTabs, nextProps);
    else island.update(nextProps);
}

onMounted(sync);
watch(
    [selected, () => props.options, () => props.label, () => props.size, () => props.vertical, () => props.disabled, className],
    sync,
    { deep: true, flush: 'post' }
);
onBeforeUnmount(() => island?.unmount());
</script>

<template>
    <div ref="host" class="solid-tabs-host"></div>
</template>
