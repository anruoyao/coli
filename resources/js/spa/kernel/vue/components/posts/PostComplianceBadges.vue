<script setup>
import AiGeneratedLabel from './AiGeneratedLabel.vue';
defineProps({ rating: { type: String, default: 'general' }, ai: Boolean });
</script>

<template>
    <div class="ios-post-badges flex flex-wrap gap-2">
        <span class="post-label ios-badge" :class="{ 'ios-badge--warning': rating !== 'general' }">{{ $t(`compliance.ratings.${rating}`) }}</span>
        <AiGeneratedLabel v-if="ai" />
    </div>
</template>
