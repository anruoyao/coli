<script setup>
defineProps({
    variant: { type: String, default: 'text', validator: value => ['text', 'rect', 'circle'].includes(value) },
    label: { type: String, default: 'Loading' },
    width: { type: String, default: '' },
    height: { type: String, default: '' }
});
</script>

<template>
    <span role="status" aria-live="polite" aria-busy="true">
        <span class="ds-sr-only">{{ label }}</span>
        <span class="ds-skeleton" :class="`ds-skeleton--${variant}`" :style="{ width: width || undefined, height: height || undefined }" aria-hidden="true"></span>
    </span>
</template>
