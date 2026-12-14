<script setup>
import { computed } from 'vue';
import SolidTabs from './SolidTabs.vue';

const props = defineProps({
    modelValue: { type: [String, Number], default: undefined },
    items: { type: Array, default: () => [] },
    label: { type: String, default: 'Tabs' },
    vertical: Boolean,
    manual: Boolean,
    disabled: Boolean
});
const emit = defineEmits(['update:modelValue']);
const activeItem = computed(() => props.items.find(item => item.value === props.modelValue && !item.disabled)
    || props.items.find(item => !item.disabled));
const activeValue = computed(() => activeItem.value?.value ?? null);
const tabOptions = computed(() => props.items.map(item => ({
    value: item.value,
    label: item.label,
    'aria-label': item['aria-label'],
    disabled: item.disabled
})));
</script>

<template>
    <div class="ds-tabs" :class="{ 'ds-tabs--vertical': vertical }">
        <SolidTabs :model-value="activeValue" :options="tabOptions" :label="label" :vertical="vertical" :disabled="disabled"
            class="ds-tab-list" @update:model-value="value => emit('update:modelValue', value)" />
        <div class="ds-tab-panels">
            <section v-for="item in items" v-show="item.value === activeValue" :key="item.value" class="ds-tab-panel"
                role="region" :aria-label="item.label" :aria-hidden="item.value !== activeValue">
                <slot :item="item">{{ item.content }}</slot>
            </section>
        </div>
    </div>
</template>
