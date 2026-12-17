<template>
    <div ref="host" class="react-bookmarks-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { useBookmarksStore } from '@D/store/bookmarks/bookmarks.store.js';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import BookmarksPage from './BookmarksPage.tsx';
import '../profile/profile.css';
import './bookmarks.css';

defineOptions({ inheritAttrs: false });

const host = shallowRef(null);
const root = shallowRef(null);
const router = useRouter();
const store = useBookmarksStore();
const auth = useAuthStore();
const lightbox = useLightboxStore();
const { t, locale } = useI18n({ useScope: 'global' });

const labels = () => ({
    title: t('labels.bookmarks'),
    description: t('labels.bookmarks_privacy_description'),
    posts: t('labels.posts'),
    loading: t('labels.loading'),
    error: t('pages.error'),
    retry: t('pages.retry'),
    empty: t('empty_state.post_bookmarks'),
    back: t('pages.back'),
    postActions: t('pages.post_actions'),
    post: {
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
    },
});

watchEffect(() => {
    if (!root.value || !host.value) return;
    root.value.render(createElement(BookmarksPage, {
        bookmarks: store.bookmarks,
        locale: locale.value,
        labels: labels(),
        navigate: destination => router.push(destination),
        requestGate: () => colibriEventBus.emit('auth-gate:request', {}),
        openLightbox: data => lightbox.add(data),
        load: () => store.fetchBookmarks({ type: 'posts' }),
    }));
});

onMounted(() => {
    store.resetBookmarks();
    root.value = createRoot(host.value);
});

onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
