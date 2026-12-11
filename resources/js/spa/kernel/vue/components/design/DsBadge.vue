<script setup>
defineProps({
    variant: { type: String, default: 'neutral', validator: value => ['neutral', 'brand', 'accent', 'success', 'warning', 'danger'].includes(value) }
});
</script>

<template>
    <span class="ds-badge" :class="`ds-badge--${variant}`"><slot /></span>
</template>
