<template>
    <div class="night-page night-page--desktop">
        <nav class="night-explore-nav" :aria-label="$t('labels.explore')">
            <RouterLink :to="{ name: 'explore_posts' }">{{ $t('labels.posts') }}</RouterLink>
            <RouterLink :to="{ name: 'explore_people' }">{{ $t('labels.people') }}</RouterLink>
            <RouterLink :to="{ name: 'events_index' }">{{ labels.heading }}</RouterLink>
        </nav>
        <TrendingTags />
        <RouterView />
    </div>
</template>

<script setup>
import { labels } from '@/kernel/vue/components/events/eventApi';
import TrendingTags from '@/kernel/vue/components/tags/TrendingTags.vue';
</script>
