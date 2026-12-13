<script setup>
import { GlassBadge } from '@thegw/liquidglass-vue';
import { statusLabel, statusTone } from './presentation.js';

defineProps({ status: { type: String, required: true } });
</script>

<template>
    <GlassBadge :text="statusLabel(status)" :speed="0" class="ios-badge" :class="`ios-badge--${statusTone(status) || 'neutral'}`" />
</template>
