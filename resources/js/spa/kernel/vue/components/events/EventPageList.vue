<script setup>
import { DsButton, DsEmptyState, DsSkeleton } from '@/kernel/vue/components/design';
import { labels } from './eventApi';

defineProps({ state: { type: Object, required: true }, empty: { type: String, required: true } });
defineEmits(['load']);
</script>

<template>
    <slot v-if="state.items.length" />
    <div v-else-if="state.loading" class="events-grid">
        <DsSkeleton v-for="item in 2" :key="item" variant="rect" width="100%" height="136px" />
    </div>
    <DsEmptyState v-else-if="!state.error && state.page > 0" :title="empty" />
    <div v-if="state.error" class="events-load" role="alert">
        <span>{{ labels.load_error }}</span>
        <DsButton variant="secondary" @click="$emit('load')">{{ labels.retry }}</DsButton>
    </div>
    <div v-else-if="state.more" class="events-load">
        <DsButton variant="secondary" :loading="state.loading" @click="$emit('load')">{{ labels.more }}</DsButton>
    </div>
</template>
