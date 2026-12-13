<script setup>
import { computed } from 'vue';
import { TabGroup, TabList, Tab, TabPanels, TabPanel } from '@headlessui/vue';
import { liquidLensDirective as vGlassLens } from '@/kernel/services/liquid-glass/islands.js';

const props = defineProps({
    modelValue: { type: [String, Number], default: undefined },
    items: { type: Array, default: () => [] },
    label: { type: String, default: 'Tabs' },
    vertical: Boolean,
    manual: Boolean,
    disabled: Boolean
});
const emit = defineEmits(['update:modelValue']);
const selectedIndex = computed(() => {
    const index = props.items.findIndex(item => item.value === props.modelValue && !item.disabled);
    return index >= 0 ? index : Math.max(0, props.items.findIndex(item => !item.disabled));
});
function select(index) {
    if (props.items[index]) emit('update:modelValue', props.items[index].value);
}
</script>

<template>
    <TabGroup as="div" class="ds-tabs" :class="{ 'ds-tabs--vertical': vertical }" :selected-index="selectedIndex" :vertical="vertical" :manual="manual" @change="select">
        <TabList as="template">
            <div v-glass-lens="{ value: items[selectedIndex]?.value ?? null, orientation: vertical ? 'vertical' : 'horizontal', disabled }"
                class="ds-tab-list glass-segments" :aria-label="label">
                <Tab v-for="item in items" :key="item.value" v-slot="{ selected }" as="button" type="button" class="ds-tab" :disabled="disabled || item.disabled">
                    <span v-if="selected" class="glass-segment-selection" data-glass-highlight aria-hidden="true"></span>
                    <span class="glass-segment-label"><slot name="tab" :item="item">{{ item.label }}</slot></span>
                </Tab>
            </div>
        </TabList>
        <TabPanels>
            <TabPanel v-for="item in items" :key="item.value" class="ds-tab-panel" :unmount="false">
                <slot :item="item">{{ item.content }}</slot>
            </TabPanel>
        </TabPanels>
    </TabGroup>
</template>
