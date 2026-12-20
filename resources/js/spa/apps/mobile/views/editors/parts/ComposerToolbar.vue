<script setup>
import DsIconButton from '@/kernel/vue/components/design/DsIconButton.vue';

defineProps({ title: { type: String, required: true }, disabled: Boolean });
defineEmits(['close']);
</script>

<template>
    <header class="composer-toolbar">
        <h1 tabindex="-1">{{ title }}</h1>
        <DsIconButton icon="x" :label="$t('pages.close')" :disabled="disabled" @click="$emit('close')" />
    </header>
</template>

<style scoped>
.composer-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    padding: calc(.375rem + env(safe-area-inset-top, 0px)) 1rem .375rem;
    border-bottom: 1px solid var(--composer-rule, var(--ds-border));
    background: var(--composer-paper, var(--ds-surface));
    color: var(--composer-text, var(--ds-text-primary));
}

.composer-toolbar h1 {
    font-size: 1.125rem;
    font-weight: 700;
    line-height: 1.3;
}

.composer-toolbar .ds-icon-button {
    flex: none;
    min-width: 44px;
    min-height: 44px;
    border: 1px solid var(--composer-rule, var(--ds-border));
    border-radius: 50%;
    background: var(--composer-silver, var(--ds-bg-1));
    color: var(--composer-muted, var(--ds-text-secondary));
}
</style>
