<template>
    <div class="react-discovery-host">
        <div ref="host"></div>
    </div>
</template>

<script setup>
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import DiscoveryPage from './DiscoveryPage.tsx';
import './discovery.css';
import '../profile/profile.css';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const lightbox = useLightboxStore();
const { t, locale } = useI18n({ useScope: 'global' });

const labels = () => {
    const zh = locale.value.startsWith('zh');
    return {
        posts: t('labels.posts'),
        people: t('labels.people'),
        explore: t('labels.explore'),
        events: window.BackendEmbeds?.events?.heading || t('labels.events'),
        search: t('pages.search'),
        searchPlaceholder: t('pages.search_placeholder'),
        contentType: t('pages.content_type'),
        allContent: t('pages.all_content'),
        typeText: zh ? '文字' : 'Text',
        type_image: t('editor.main_menu.image.title'),
        type_video: t('editor.main_menu.video.title'),
        type_gif: 'GIF',
        type_audio: t('editor.main_menu.audio.title'),
        type_document: t('editor.main_menu.document.title'),
        type_poll: t('editor.main_menu.poll.title'),
        sort: t('pages.sort'),
        latest: t('pages.latest'),
        popular: t('pages.popular'),
        view: t('labels.view'),
        grid: t('tag.grid_view'),
        list: t('tag.list_view'),
        results: t('pages.results'),
        loading: t('pages.loading'),
        resultCount: zh ? '共 {count} 条' : '{count} results',
        empty: t('pages.no_results'),
        emptyCaption: t('pages.no_results_caption'),
        emptyPeople: t('empty_state.empty'),
        emptyPeopleFilter: t('empty_state.explore.people.filter'),
        clearFilters: t('pages.clear_filters'),
        retry: t('pages.retry'),
        error: t('pages.error'),
        clearSearch: zh ? '清除搜索' : 'Clear search',
        loadMore: t('pages.load_more'),
        end: t('pages.end'),
        followers: t('labels.followers_count', { count: '{count}' }),
        tagFollow: t('tag.follow'),
        tagFollowing: t('tag.following'),
        tagUnavailable: t('tag.unavailable'),
        tagEmpty: t('tag.empty'),
        tagError: t('tag.error'),
        tagPosts: t('tag.posts', { count: '{count}' }),
        tagFollowers: t('tag.followers', { count: '{count}' }),
        back: t('pages.back'),
        allTags: t('labels.explore'),
    };
};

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
});

watchEffect(() => {
    if (!root.value || !host.value) return;
    root.value.render(createElement(DiscoveryPage, {
        routeName: String(route.name || ''),
        slug: String(route.params.slug || ''),
        routeQuery: { ...route.query },
        fullPath: route.fullPath,
        isGuest: Boolean(auth.isGuest),
        viewerId: auth.userData?.id ?? null,
        locale: locale.value,
        labels: labels(),
        followLabels: {
            follow: t('labels.follow_button'),
            following: t('labels.unfollow_button'),
            requested: t('labels.follow_requested_button'),
            unfollow: t('follow.unfollow'),
            cancelRequest: t('follow.cancel_request'),
            failed: t('follow.failed'),
            unavailable: t('follow.unavailable'),
        },
        navigate: location => router.push(location),
        replace: location => router.replace(location),
        requestGate: returnTo => colibriEventBus.emit('auth-gate:request', returnTo ? { returnTo } : {}),
        openLightbox: data => lightbox.add(data),
        postLabels: postLabels(),
    }));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
