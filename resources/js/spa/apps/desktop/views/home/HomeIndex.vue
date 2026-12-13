<script setup>
import { useTimelineStore } from '@D/store/timeline/timeline.store.js';
import { useGuestFeedStore } from '@D/store/timeline/guest-feed.store.js';
import { useExplorePostsStore } from '@D/store/explore/posts.store.js';
import { usePinsStore } from '@D/store/timeline/pins.store.js';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import StoriesFeed from '@D/components/stories/feed/StoriesFeed.vue';
import TimelinePublication from '@D/components/timeline/feed/TimelinePublication.vue';
import TimelineContainer from '@D/components/layout/TimelineContainer.vue';
import FeedUpdate from '@D/components/timeline/update/FeedUpdate.vue';
import HomeFeed from '@/kernel/vue/components/timeline/HomeFeed.vue';

const stores = {
    authStore: useAuthStore(), timelineStore: useTimelineStore(), guestFeedStore: useGuestFeedStore(),
    explorePostsStore: useExplorePostsStore(), pinsStore: usePinsStore(), prefetch: true
};
</script>

<template>
    <TimelineContainer class="night-page night-page--desktop night-home">
        <HomeFeed :stores="stores">
            <template #stories><StoriesFeed /></template>
            <template #updates="{ posts, apply }"><FeedUpdate :posts="posts" @click="apply" /></template>
            <template #post="{ post, pinned, remove }">
                <TimelinePublication compact :post-data="post" :is-pinned="pinned" @delete="remove" />
            </template>
        </HomeFeed>
    </TimelineContainer>
</template>
