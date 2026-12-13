<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Switch } from '@glass/controls/Switch.tsx';
import { mountGlassIsland } from '@/kernel/services/liquid-glass/islands.js';

const model = defineModel({ type: Boolean, default: false });
const props = defineProps({ title: String, description: String, disabled: Boolean });
const host = ref(null);
let island;

function sync() {
    const config = {
        checked: model.value,
        onChange: value => { model.value = value; },
        label: props.title,
        description: props.description,
        labelSide: 'left',
        disabled: props.disabled,
        color: getComputedStyle(host.value).getPropertyValue('--ds-accent-solid').trim() || '#1766cf',
        lensScale: 1.2,
    };
    if (island) island.update(config);
    else island = mountGlassIsland(host.value, Switch, config);
}
onMounted(sync);
watch(() => [model.value, props.title, props.description, props.disabled], sync, { flush: 'post' });
onBeforeUnmount(() => island?.unmount());
</script>

<template>
    <div ref="host" class="settings-switch glass-switch"></div>
</template>
