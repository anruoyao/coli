<script setup>
import DsIconButton from './DsIconButton.vue';

defineProps({
    label: { type: String, required: true },
    disabled: Boolean,
    muted: Boolean,
});
</script>

<template>
    <DsIconButton :class="{ 'ds-modal-close-muted': muted }" :label="label" icon="x" variant="secondary" :disabled="disabled" />
</template>

<style scoped>
.ds-modal-close-muted {
    --ds-surface: #fff;
    --ds-surface-hover: #f5f8f7;
    --ds-border-strong: #a9bdc0;
    --ds-text-primary: #1c282b;
    --ds-focus-ring: #145a70;
}

:root[data-theme='dark'] .ds-modal-close-muted {
    --ds-surface: #161f24;
    --ds-surface-hover: #213037;
    --ds-border-strong: #687d86;
    --ds-text-primary: #e9f0f1;
    --ds-focus-ring: #a8deeb;
}
</style>
