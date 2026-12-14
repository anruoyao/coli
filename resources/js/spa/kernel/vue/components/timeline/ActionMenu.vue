<script setup>
import { computed, nextTick, onBeforeUnmount, ref, shallowRef, watch, watchEffect } from 'vue';
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import ActionMenuReact from './ActionMenuReact.tsx';

const props = defineProps({ label: String, icon: String, items: Array });
const emit = defineEmits(['select']);
const trigger = ref(null);
const host = shallowRef(null);
const root = shallowRef(null);
const mounted = ref(false);
const initialFocus = ref('none');
const triggerIconType = computed(() => props.icon === 'circle-dots' ? 'line' : 'solid');
let releaseTimer = null;

const mountMenu = async focus => {
    clearTimeout(releaseTimer);
    initialFocus.value = focus;
    mounted.value = true;
    await nextTick();
};

const handleOpenChange = open => {
    if (open) clearTimeout(releaseTimer);
};

const handleCloseComplete = () => {
    clearTimeout(releaseTimer);
    releaseTimer = setTimeout(() => {
        mounted.value = false;
        nextTick(() => trigger.value?.focus({ preventScroll: true }));
    }, 500);
};

watchEffect(() => {
    if (!host.value) return;

    if (!root.value) root.value = createRoot(host.value);

    root.value.render(createElement(ActionMenuReact, {
        label: props.label || '',
        items: props.items || [],
        initialFocus: initialFocus.value,
        onOpenChange: handleOpenChange,
        onCloseComplete: handleCloseComplete,
        onSelect: value => emit('select', value),
    }));
});

watch(host, hostNode => {
    if (hostNode || !root.value) return;
    root.value.unmount();
    root.value = null;
});

onBeforeUnmount(() => {
    clearTimeout(releaseTimer);
    root.value?.unmount();
    root.value = null;
});
</script>

<template>
    <button
        v-show="!mounted"
        ref="trigger"
        type="button"
        class="ios-icon-button action-menu-trigger"
        :aria-label="label"
        aria-haspopup="menu"
        :aria-expanded="false"
        @click="mountMenu('none')"
        @keydown.down.prevent="mountMenu('first')"
    >
        <SvgIcon :name="icon || 'dots-horizontal'" :type="triggerIconType" classes="size-5" />
    </button>
    <div v-if="mounted" ref="host" class="timeline-action-menu-host contents"></div>
</template>
