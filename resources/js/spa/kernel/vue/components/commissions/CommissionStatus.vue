<script setup>
import { statusLabel, statusTone } from './presentation.js';

defineProps({ status: { type: String, required: true } });
</script>

<template>
    <span class="ios-badge" :class="`ios-badge--${statusTone(status) || 'neutral'}`">{{ statusLabel(status) }}</span>
</template>
