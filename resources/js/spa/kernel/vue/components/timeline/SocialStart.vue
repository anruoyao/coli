<script setup>
import FeedPlaceholder from './FeedPlaceholder.vue';
import WorkPlaceholder from '../pages/WorkPlaceholder.vue';

const explore = /^\/explore\/?$/.test(window.location.pathname);
</script>

<template>
    <div class="social-start">
        <div class="social-start__bar">
            <img :src="$embedder('assets.logos.url')" :alt="$config('app.name')" width="32" height="32">
            {{ $t('pages.loading') }}
        </div>
        <section v-if="explore" class="night-explore" aria-hidden="true">
            <div class="night-filters ios-explore-filters">
                <span v-for="row in 3" :key="row" class="ds-skeleton"></span>
            </div>
            <div class="night-results-heading"><span class="ds-skeleton"></span></div>
            <WorkPlaceholder view="grid" />
        </section>
        <FeedPlaceholder v-else />
    </div>
</template>
