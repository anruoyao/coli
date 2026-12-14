<template>
    <aside class="ios-desktop-context-rail" :aria-label="$t('labels.explore')">
        <section v-if="!authStore.isGuest && !hasPageRecommendations" class="ios-desktop-rail-section">
            <FollowRecommendationList />
        </section>
        <section class="ios-desktop-rail-section">
            <TrendingTags />
        </section>
    </aside>
</template>

<script setup>
import { useAuthStore } from '@D/store/auth/auth.store.js';
import FollowRecommendationList from '@D/components/recommend/follow/list/FollowRecommendationList.vue';
import TrendingTags from '@/kernel/vue/components/tags/TrendingTags.vue';
import { computed } from 'vue';
import { useRoute } from 'vue-router';

const authStore = useAuthStore();
const route = useRoute();
const hasPageRecommendations = computed(() => {
    return route.path.startsWith('/marketplace')
        || route.path.startsWith('/jobs')
        || route.path.startsWith('/@');
});
</script>
