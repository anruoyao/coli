<script setup>
import { computed } from 'vue';
import { TabGroup, TabList, Tab, TabPanels, TabPanel } from '@headlessui/vue';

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
    emit('update:modelValue', props.items[index].value);
}
</script>

<template>
    <TabGroup as="div" class="ds-tabs" :class="{ 'ds-tabs--vertical': vertical }" :selected-index="selectedIndex" :vertical="vertical" :manual="manual" @change="select">
        <TabList class="ds-tab-list" :aria-label="label">
            <Tab v-for="item in items" :key="item.value" as="button" type="button" class="ds-tab" :disabled="disabled || item.disabled">
                <slot name="tab" :item="item">{{ item.label }}</slot>
            </Tab>
        </TabList>
        <TabPanels>
            <TabPanel v-for="item in items" :key="item.value" class="ds-tab-panel" :unmount="false">
                <slot :item="item">{{ item.content }}</slot>
            </TabPanel>
        </TabPanels>
    </TabGroup>
</template>
