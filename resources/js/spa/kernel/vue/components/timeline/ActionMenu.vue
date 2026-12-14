<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { createElement } from 'react';
import {
    GlassMenu, GlassMenuContent, GlassMenuItem, GlassMenuTrigger,
} from '@glass/glass-menu.tsx';
import { mountGlassTree } from '@/kernel/services/liquid-glass/islands.js';

const props = defineProps({ label: String, icon: String, items: Array });
const emit = defineEmits(['select']);
const host = ref(null);
const trigger = ref(null);
const open = ref(false);
let island;
const triggerIconType = computed(() => props.icon === 'circle-dots' ? 'line' : 'solid');

function renderMenu() {
    const icon = createElement('svg', {
        viewBox: '0 0 24 24', width: 20, height: 20, fill: 'currentColor', 'aria-hidden': true,
    }, props.icon === 'circle-dots'
        ? createElement('circle', { cx: 12, cy: 12, r: 10, fill: 'none', stroke: 'currentColor', strokeWidth: 1.7 }) : null,
    ...[7, 12, 17].map(cx => createElement('circle', { key: cx, cx, cy: 12, r: 1.5 })));

    return createElement(GlassMenu, {
        // Keep the menu's measured, default motion. The quick preset makes a
        // dense timeline menu feel like it flashed into place.
        tempo: 'default',
        open: true,
        onOpenChange: value => { if (!value) open.value = false; },
    },
        createElement(GlassMenuTrigger, {
            className: 'ios-icon-button action-menu-trigger',
            'aria-label': props.label,
        }, icon),
        createElement(GlassMenuContent, {
            align: 'end',
            'aria-label': props.label,
            className: 'timeline-more-menu',
        },
            ...(props.items || []).map(item => createElement(GlassMenuItem, {
                key: item.value,
                disabled: item.disabled,
                destructive: item.destructive || undefined,
                onSelect: () => emit('select', item.value),
            }, item.label))));
}

async function mountMenu() {
    await nextTick();
    if (open.value && host.value) island = mountGlassTree(host.value, renderMenu);
}

watch(open, (visible) => {
    if (visible) {
        mountMenu();
    } else {
        island?.unmount();
        island = null;
        nextTick(() => trigger.value?.focus({ preventScroll: true }));
    }
});

watch(() => [props.label, props.icon, props.items], () => island?.update(renderMenu), { deep: true });
onBeforeUnmount(() => island?.unmount());
</script>

<template>
    <button v-if="!open" ref="trigger" type="button" class="ios-icon-button action-menu-trigger"
        :aria-label="label" aria-haspopup="menu" :aria-expanded="false" @click="open = true" @keydown.down.prevent="open = true">
        <SvgIcon :name="icon || 'dots-horizontal'" :type="triggerIconType" classes="size-5" />
    </button>
    <div v-else ref="host" class="contents"></div>
</template>
