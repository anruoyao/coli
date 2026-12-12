<script setup>
defineProps({ preview: Boolean });
</script>

<template>
    <div role="status" :aria-label="preview ? undefined : $t('pages.loading')" aria-busy="true">
        <div v-for="row in 3" :key="row" class="feed-placeholder" aria-hidden="true">
            <div class="feed-placeholder__author">
                <span class="ds-skeleton ds-skeleton--circle"></span>
                <span class="ds-skeleton feed-placeholder__name"></span>
                <span class="ds-skeleton feed-placeholder__handle"></span>
            </div>
            <span class="ds-skeleton"></span>
            <span class="ds-skeleton feed-placeholder__text"></span>
            <span v-if="row !== 2" class="ds-skeleton feed-placeholder__media"></span>
            <div class="feed-placeholder__actions">
                <span v-for="action in 5" :key="action" class="ds-skeleton"></span>
            </div>
        </div>
    </div>
</template>
