<template>
    <div class="night-page night-page--desktop">
        <nav class="night-explore-nav" :aria-label="$t('labels.explore')">
            <RouterLink :to="{ name: 'explore_posts' }">{{ $t('labels.posts') }}</RouterLink>
            <RouterLink :to="{ name: 'explore_people' }">{{ $t('labels.people') }}</RouterLink>
            <RouterLink :to="{ name: 'explore_cosplay' }">{{ $t('cosplay.characters') }}</RouterLink>
        </nav>
        <TrendingTags />
        <RouterView />
    </div>
</template>

<script setup>
import TrendingTags from '@/kernel/vue/components/tags/TrendingTags.vue';
</script>
