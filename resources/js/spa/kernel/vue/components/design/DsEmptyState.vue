<script setup>
import DsButton from './DsButton.vue';

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    actionLabel: { type: String, default: '' },
    loading: Boolean,
    disabled: Boolean
});
const emit = defineEmits(['action']);
</script>

<template>
    <div class="ds-empty">
        <div v-if="$slots.icon" class="ds-empty-icon" aria-hidden="true"><slot name="icon" /></div>
        <h3 class="ds-h4">{{ title }}</h3>
        <p v-if="description" class="ds-empty-description">{{ description }}</p>
        <slot />
        <slot name="action">
            <DsButton v-if="actionLabel" :loading="loading" :disabled="disabled" @click="emit('action')">{{ actionLabel }}</DsButton>
        </slot>
    </div>
</template>
