<script setup>
import { ref } from 'vue';
import SvgIcon from '../icons/SvgIcon.vue';

defineProps({
    variant: { type: String, default: 'primary', validator: value => ['primary', 'secondary', 'ghost', 'accent', 'danger'].includes(value) },
    size: { type: String, default: 'md', validator: value => ['sm', 'md', 'lg'].includes(value) },
    type: { type: String, default: 'button' },
    loading: Boolean,
    disabled: Boolean,
    block: Boolean,
    icon: { type: String, default: '' },
    iconType: { type: String, default: 'solid' }
});
const element = ref(null);
defineExpose({ element, focus: () => element.value?.focus() });
</script>

<template>
    <button
        ref="element"
        class="ds-button"
        :class="[`ds-button--${variant}`, `ds-button--${size}`, { 'ds-button--block': block }]"
        :type="type"
        :disabled="disabled || loading"
        :aria-busy="loading || undefined"
    >
        <span v-if="loading" class="ds-spinner" aria-hidden="true"></span>
        <span v-else-if="icon || $slots.icon" class="ds-icon" aria-hidden="true">
            <slot name="icon"><SvgIcon :name="icon" :type="iconType" /></slot>
        </span>
        <slot />
    </button>
</template>
