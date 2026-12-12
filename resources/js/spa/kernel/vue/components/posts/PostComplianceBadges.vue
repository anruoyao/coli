<script setup>
import { GlassBadge } from '@thegw/liquidglass-vue';
import AiGeneratedLabel from './AiGeneratedLabel.vue';
defineProps({ rating: { type: String, default: 'general' }, ai: Boolean });
</script>

<template>
    <div class="flex flex-wrap gap-2">
        <GlassBadge :text="$t(`compliance.ratings.${rating}`)" class="ios-badge" :class="{ 'ios-badge--warning': rating !== 'general' }" />
        <AiGeneratedLabel v-if="ai" />
    </div>
</template>
