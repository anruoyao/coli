<script setup>
defineProps({
    as: { type: String, default: 'div' },
    raised: Boolean
});
</script>

<template>
    <component :is="as" class="ds-card" :class="{ 'ds-card--raised': raised }">
        <header v-if="$slots.header" class="ds-card-header"><slot name="header" /></header>
        <slot />
        <footer v-if="$slots.footer" class="ds-card-footer"><slot name="footer" /></footer>
    </component>
</template>
