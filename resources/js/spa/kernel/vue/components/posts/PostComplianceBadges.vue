<script setup>
import AiGeneratedLabel from './AiGeneratedLabel.vue';
defineProps({ rating: { type: String, default: 'general' }, ai: Boolean });
</script>

<template>
    <div class="flex flex-wrap gap-2 text-cap-s font-medium text-lab-pr">
        <span class="rounded-full border border-bord-pr px-2 py-1">{{ $t(`compliance.ratings.${rating}`) }}</span>
        <AiGeneratedLabel v-if="ai" />
    </div>
</template>
