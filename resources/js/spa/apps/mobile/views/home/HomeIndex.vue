<script setup>
import { useTimelineStore } from '@M/store/timeline/timeline.store.js';
import { useGuestFeedStore } from '@M/store/timeline/guest-feed.store.js';
import { useExplorePostsStore } from '@M/store/explore/posts.store.js';
import { usePinsStore } from '@M/store/timeline/pins.store.js';
import { useAuthStore } from '@M/store/auth/auth.store.js';
import TimelinePublication from '@M/components/timeline/feed/TimelinePublication.vue';
import TimelineContainer from '@M/components/timeline/feed/TimelineContainer.vue';
import FeedUpdate from '@M/components/timeline/update/FeedUpdate.vue';
import StoriesFeed from '@M/components/stories/feed/StoriesFeed.vue';
import FollowRecommendation from '@M/components/recommend/follow/FollowRecommendation.vue';
import HomeFeed from '@/kernel/vue/components/timeline/HomeFeed.vue';

const stores = {
    authStore: useAuthStore(), timelineStore: useTimelineStore(), guestFeedStore: useGuestFeedStore(),
    explorePostsStore: useExplorePostsStore(), pinsStore: usePinsStore()
};
</script>

<template>
    <TimelineContainer class="night-page night-page--mobile night-home">
        <HomeFeed :stores="stores">
            <template #stories><StoriesFeed /></template>
            <template #updates="{ posts, apply }"><FeedUpdate :posts="posts" @click="apply" /></template>
            <template #post="{ post, pinned, remove, index }">
                <TimelinePublication compact :post-data="post" :is-pinned="pinned" @delete="remove" />
                <FollowRecommendation v-if="!stores.authStore.isGuest && !pinned && (index + 1) % 35 === 0" />
            </template>
        </HomeFeed>
    </TimelineContainer>
</template>
