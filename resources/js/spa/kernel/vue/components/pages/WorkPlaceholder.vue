<script setup>
defineProps({ view: { type: String, required: true } });
</script>

<template>
    <div class="night-work-grid" :class="`night-work-grid--${view}`" aria-hidden="true">
        <div v-for="item in 6" :key="item" class="night-work work-placeholder">
            <span class="night-work-image ds-skeleton"></span>
            <span class="ds-skeleton work-placeholder__title"></span>
            <span class="ds-skeleton work-placeholder__author"></span>
        </div>
    </div>
</template>
