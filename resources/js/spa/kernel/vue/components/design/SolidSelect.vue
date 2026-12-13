<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { GlassSelect } from '@glass/glass-select.tsx';
import { mountGlassIsland } from '@/kernel/services/liquid-glass/islands.js';

const props = defineProps({ label: String, options: Array, disabled: Boolean, placeholder: String });
const value = defineModel();
const host = ref(null);
let island;

const optionKey = option => `${typeof option.value}:${option.value}`;

function sync() {
    const options = props.options || [];
    const selected = options.find(option => option.value === value.value);
    const config = {
        label: props.label,
        options: options.map(option => ({ ...option, value: optionKey(option) })),
        value: selected ? optionKey(selected) : null,
        disabled: props.disabled,
        placeholder: props.placeholder,
        tempo: 'quick',
        className: 'glass-select',
        onValueChange: key => { value.value = options.find(option => optionKey(option) === key)?.value ?? null; },
    };
    if (island) island.update(config);
    else island = mountGlassIsland(host.value, GlassSelect, config);
}

onMounted(sync);
watch(() => [value.value, props.label, props.options, props.disabled, props.placeholder], sync, { deep: true, flush: 'post' });
onBeforeUnmount(() => island?.unmount());
</script>

<template>
    <div ref="host" class="glass-select-island"></div>
</template>
