<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    src: { type: String, default: '' },
    alt: { type: String, default: '' },
    name: { type: String, default: '' },
    size: { type: String, default: 'md', validator: value => ['sm', 'md', 'lg'].includes(value) },
    circle: Boolean
});
const failed = ref(false);
const accessibleName = computed(() => props.alt || props.name);
const initials = computed(() => Array.from(props.name.trim()).slice(0, 2).join('').toLocaleUpperCase() || '?');
watch(() => props.src, () => { failed.value = false; });
</script>

<template>
    <span
        class="ds-avatar"
        :class="[`ds-avatar--${size}`, { 'ds-avatar--circle': circle }]"
        :role="accessibleName ? 'img' : undefined"
        :aria-label="accessibleName || undefined"
        :aria-hidden="accessibleName ? undefined : true"
    >
        <img v-if="src && !failed" :src="src" alt="" loading="lazy" @error="failed = true">
        <span v-else aria-hidden="true"><slot>{{ initials }}</slot></span>
    </span>
</template>
