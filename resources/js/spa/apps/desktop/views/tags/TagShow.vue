<script setup>
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useExplorePostsStore } from '@D/store/explore/posts.store.js';
import TagPage from '@/kernel/vue/components/tags/TagPage.vue';
import TimelinePublication from '@D/components/timeline/feed/TimelinePublication.vue';
import { useDeletePost } from '@/kernel/vue/composables/delete-post/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';

defineProps({ slug: { type: String, required: true } });
const auth = useAuthStore();
const recommendations = useExplorePostsStore();
function refreshTagFeed() {
    if (recommendations.filter.source === 'tags') recommendations.setSource('tags', true);
}
const { postDeleter } = useDeletePost();
function remove(post) {
    postDeleter(post, id => colibriEventBus.emit('timeline:post-deleted', id));
}
</script>

<template>
    <div class="night-page night-page--desktop">
        <TagPage :slug="slug" :guest="auth.isGuest" @follow-changed="refreshTagFeed">
            <template #post="{ post }"><TimelinePublication :postData="post" @delete="remove(post)" /></template>
        </TagPage>
    </div>
</template>
