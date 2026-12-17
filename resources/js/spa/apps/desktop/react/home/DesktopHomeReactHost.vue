<template>
    <div ref="host" class="react-home-host"></div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, shallowRef, watch, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useTimelineStore } from '@D/store/timeline/timeline.store.js';
import { useGuestFeedStore } from '@D/store/timeline/guest-feed.store.js';
import { useExplorePostsStore } from '@D/store/explore/posts.store.js';
import { usePinsStore } from '@D/store/timeline/pins.store.js';
import { useStoriesStore } from '@D/store/stories/stories.store.js';
import { useStoriesEditorStore } from '@D/store/stories/editor.store.js';
import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { useHomeFeed } from '@/kernel/vue/components/timeline/useHomeFeed.js';
import HomePage from './HomePage.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const timeline = useTimelineStore();
const guestFeed = useGuestFeedStore();
const explore = useExplorePostsStore();
const pins = usePinsStore();
const stories = useStoriesStore();
const storiesEditor = useStoriesEditorStore();
const storiesLoading = shallowRef(false);
const lightbox = useLightboxStore();
const { t, locale } = useI18n({ useScope: 'global' });
const feed = useHomeFeed({
    authStore: auth,
    timelineStore: timeline,
    guestFeedStore: guestFeed,
    explorePostsStore: explore,
    pinsStore: pins,
    prefetch: true,
});
const current = computed(() => ({ ...feed.current.value }));
const postLabels = () => ({
    postActions: t('pages.post_actions'),
    viewMedia: t('pages.view_media'),
    like: t('pages.like'),
    comments: t('labels.comments'),
    showAllComments: t('labels.show_all_comments'),
    leaveComment: t('labels.leave_comment'),
    translate: t('dd.translate'),
    translating: t('labels.translating'),
    translatedFrom: language => t('labels.translated_from', { language_name: language }),
    showUntranslated: t('dd.show_untranslated'),
    bookmark: t('dd.post.bookmark'),
    unbookmark: t('dd.post.unbookmark'),
    openPost: t('dd.post.open_post'),
    quote: t('dd.post.quote_post'),
    mention: name => t('dd.post.mention_author', { name: `@${name}` }),
    addToCollection: t('collection.add_to_collection'),
    share: t('dd.post.share'),
    copyLink: t('dd.post.copy_link'),
    copyText: t('dd.copy_text'),
    report: t('dd.post.report_post'),
    delete: t('dd.post.delete_post'),
    deleteTitle: t('prompt.delete_post.title'),
    deleteDescription: t('prompt.delete_post.description'),
    pin: t('dd.post.profile_pin'),
    unpin: t('dd.post.profile_unpin'),
    mediaUnavailable: t('pages.image_failed'),
    ageGate: t('compliance.verify_to_view'),
    collectionAdded: t('collection.added'),
    collectionLoadFailed: t('collection.load_failed'),
    collectionNoItems: t('collection.no_collections'),
    newCollection: t('collection.new_collection'),
    newCollectionPlaceholder: t('collection.new_title_placeholder'),
    createAndAdd: t('collection.create_and_add'),
    cancel: t('collection.cancel'),
    save: t('collection.save'),
    views: count => t('story.views_number', { n: count }, count),
    contentRating: rating => t(`compliance.ratings.${rating}`),
    aiGenerated: t('labels.ai_generated'),
    linkPreview: t('labels.view'),
    document: t('labels.document'),
    addReaction: t('dd.add_reaction'),
    sensitiveTitle: t('labels.sensitive_content.title'),
    sensitiveDescription: t('labels.sensitive_content.description'),
    revealSensitive: t('labels.sensitive_content.button'),
    publicPoll: t('labels.public_poll'),
    votes: count => t('labels.votes_number', { number: count }),
    activePoll: t('labels.active_poll'),
    finalResults: t('labels.final_results'),
});
const labels = () => ({
    feed: t('labels.home'),
    following: t('labels.following'),
    forYou: t('labels.for_you'),
    recommendationSource: t('tag.followed_source'),
    allSources: t('tag.all_source'),
    followedTags: t('tag.followed_source'),
    stories: t('labels.stories'),
    newStory: t('labels.new_story'),
    story: t('labels.story'),
    composerPlaceholder: t('editor.post_text_input_placeholder'),
    uploadImages: t('labels.upload_images'),
    addToCollection: t('collection.add_to_collection'),
    emptyFeed: t('pages.empty_feed'),
    emptyFeedCaption: t('pages.empty_feed_caption'),
    search: t('labels.search'),
    newPost: t('editor.new_post'),
    explore: t('labels.explore'),
    pinned: t('labels.pinned'),
    newPosts: locale.value.startsWith('zh') ? '查看 {count} 条新帖子' : 'Show {count} new posts',
    loadError: t('pages.error'),
    retry: t('pages.retry'),
    loading: t('labels.loading'),
    loadMore: t('pages.load_more'),
    post: postLabels(),
});
const removePost = post => {
    if (auth.isGuest) return;
    colibriEventBus.emit('timeline:post-deleted', post.id);
    timeline.removePost(post.id);
    explore.posts = explore.posts.filter(item => item.id !== post.id);
    pins.posts = pins.posts.filter(item => item.id !== post.id);
};

const loadMorePosts = () => { void feed.loadMorePosts(); };
const retryFeed = () => { void feed.retryFeed(); };

watch(() => auth.userData?.id, async (userId, previousId, onCleanup) => {
    if (!userId) {
        storiesLoading.value = false;
        return;
    }
    if (previousId && previousId !== userId) stories.storiesFeed = [];

    let active = true;
    onCleanup(() => { active = false; });
    storiesLoading.value = true;
    try {
        await stories.fetchStoriesFeed();
    } catch {
        // The composer and the Create Story action remain available.
    } finally {
        if (active) storiesLoading.value = false;
    }
}, { immediate: true });

watchEffect(() => {
    if (!root.value || !host.value) return;
    const user = auth.userData;
    root.value.render(createElement(HomePage, {
        isGuest: auth.isGuest,
        user: user ? { id: user.id, name: user.name, username: user.username, avatarUrl: user.avatar_url } : null,
        locale: locale.value,
        labels: labels(),
        activeTab: feed.activeTab.value,
        recommendationSource: feed.recommendationSource.value,
        current: current.value,
        activePosts: feed.activePosts.value.map(post => ({ ...post })),
        activeUpdates: feed.activeUpdates.value.map(post => ({ ...post })),
        globalPinnedPosts: feed.globalPinnedPosts.value.map(post => ({ ...post })),
        feedError: feed.feedError.value,
        stories: stories.storiesFeed.map(story => ({ ...story, relations: story.relations ? { ...story.relations } : story.relations })),
        storiesLoading: storiesLoading.value,
        navigate: destination => router.push(destination),
        requestGate: () => colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath }),
        switchTab: feed.switchTab,
        switchSource: feed.switchSource,
        applyUpdate: feed.applyUpdate,
        loadMorePosts,
        retryFeed,
        openEditor: section => colibriEventBus.emit('post-editor:open', { section }),
        createStory: () => storiesEditor.openEditor(),
        openLightbox: data => lightbox.add(data),
        removePost,
    }));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
