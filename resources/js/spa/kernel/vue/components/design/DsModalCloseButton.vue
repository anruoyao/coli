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
    --ds-surface: var(--ds-bg-1);
}
</style>
