<script setup>
import FeedPlaceholder from './FeedPlaceholder.vue';
</script>

<template>
    <div class="social-start">
        <div class="social-start__bar">
            <img :src="$embedder('assets.logos.url')" :alt="$config('app.name')" width="32" height="32">
            {{ $t('pages.loading') }}
        </div>
        <FeedPlaceholder />
    </div>
</template>
