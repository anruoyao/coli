<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { createElement, useEffect, useState } from 'react';
import { createMenuController } from '@ui-sdk/core/menu';
import {
    GlassMenu, GlassMenuContent, GlassMenuItem, GlassMenuTrigger,
} from '@glass/glass-menu.tsx';
import {
    GlassButtonGroup, GlassButtonGroupItem,
} from '@glass/glass-button-group.tsx';
import { mountGlassTree } from '@/kernel/services/liquid-glass/islands.js';

const props = defineProps({ label: String, icon: String, items: Array });
const emit = defineEmits(['select']);
const host = ref(null);
const trigger = ref(null);
const open = ref(false);
let island;
const triggerIconType = computed(() => props.icon === 'circle-dots' ? 'line' : 'solid');

function createMenuIcon(iconName) {
    return createElement('svg', {
        viewBox: '0 0 24 24', width: 20, height: 20, fill: 'currentColor', 'aria-hidden': true,
    }, iconName === 'circle-dots'
        ? createElement('circle', { cx: 12, cy: 12, r: 10, fill: 'none', stroke: 'currentColor', strokeWidth: 1.7 }) : null,
    ...[7, 12, 17].map(cx => createElement('circle', { key: cx, cx, cy: 12, r: 1.5 })));
}

function TimelineMoreMenu({ label, icon, items, onSelect, onClose }) {
    const [controller] = useState(() => createMenuController());

    useEffect(() => {
        void controller.open({ focus: 'first' });
    }, [controller]);

    return createElement(GlassMenu, {
        // The button group owns the trigger glass, so the menu can grow out of
        // the same surface and return to it at the measured default tempo.
        tempo: 'default',
        controller,
        onOpenChangeComplete: value => { if (!value) onClose(); },
    },
        createElement(GlassButtonGroup, {
            'aria-label': label,
            size: 'lg',
            className: 'timeline-more-group',
        },
            createElement(GlassMenuTrigger, {
                asChild: true,
            },
                createElement(GlassButtonGroupItem, {
                    'aria-label': label,
                    className: 'timeline-more-trigger px-0',
                }, icon))),
        createElement(GlassMenuContent, {
            align: 'end',
            'aria-label': label,
            className: 'timeline-more-menu',
        },
            ...(items || []).map(item => createElement(GlassMenuItem, {
                key: item.value,
                disabled: item.disabled,
                destructive: item.destructive || undefined,
                onSelect: () => onSelect(item.value),
            }, item.label))));
}

function renderMenu() {
    return createElement(TimelineMoreMenu, {
        label: props.label,
        icon: createMenuIcon(props.icon),
        items: props.items,
        onSelect: value => emit('select', value),
        onClose: () => { open.value = false; },
    });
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
