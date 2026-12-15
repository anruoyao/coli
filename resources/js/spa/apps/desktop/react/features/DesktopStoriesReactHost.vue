<template>
    <div ref="host" class="react-stories-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, shallowRef, watch, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useStoriesStore } from '@D/store/stories/stories.store.js';
import StoriesPage from './StoriesPage.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const store = useStoriesStore();
const { t, locale } = useI18n({ useScope: 'global' });
let requestedStory = '';
const loading = ref(true);
const loadError = ref('');

const loadStory = async storyUuid => {
    if (!storyUuid || storyUuid === requestedStory) return;
    requestedStory = storyUuid;
    loading.value = true;
    loadError.value = '';
    try {
        await store.fetchStory(storyUuid);
    } catch (error) {
        loadError.value = error?.message || t('pages.error');
    } finally {
        loading.value = false;
    }
};

watch(() => String(route.params.story_uuid || ''), storyUuid => {
    void loadStory(storyUuid);
}, { immediate: true });

watchEffect(() => {
    if (!root.value || !host.value) return;
    const storyUuid = String(route.params.story_uuid || '');
    const sharedStories = window.embedder('sharing.stories', []);
    const shareOptions = Array.isArray(sharedStories) ? sharedStories.map(item => ({ ...item })) : [];
    root.value.render(createElement(StoriesPage, {
        storyUuid,
        stories: (store.stories || []).map(story => ({
            ...story,
            relations: {
                ...story.relations,
                frames: [...(story.relations?.frames || [])],
            },
            permissions: { ...story.permissions },
            meta: { ...story.meta },
        })),
        loading: loading.value,
        loadError: loadError.value,
        fetchViews: frameId => store.fetchAndReturnStoryViews(frameId),
        recordView: (uuid, frameId) => store.recordStoryView(uuid, frameId),
        deleteStory: (uuid, frameId) => store.deleteStory(uuid, frameId),
        navigateHome: () => router.push({ name: 'home_index' }),
        navigateChat: chatId => router.push({ name: 'messenger_chat', params: { chat_id: chatId } }),
        replaceStory: uuid => router.replace({ name: 'stories_index', params: { story_uuid: uuid } }),
        locale: locale.value,
        shareOptions,
        labels: {
            close: t('labels.close'),
            pause: t('labels.pause'),
            play: t('labels.play'),
            delete: t('dd.story.delete_story'),
            views: t('dd.story.show_views'),
            description: t('labels.description'),
            share: t('story.share_story'),
            reply: t('story.reply_story_author', { name: '' }).trim(),
            send: t('labels.send_message'),
            cancel: t('labels.cancel'),
            noViews: t('story.no_view_yet'),
            previous: t('labels.previous'),
            next: t('labels.next'),
            error: t('pages.error'),
            loading: t('labels.loading'),
            copyLink: t('labels.copy_link'),
            copied: t('labels.copied'),
            stories: t('pages.story_section'),
            storyActions: t('pages.post_actions'),
            storyMedia: locale.value.startsWith('zh') ? '故事媒体' : 'Story media',
            storyUnavailable: t('pages.error'),
            comingSoon: locale.value.startsWith('zh') ? '此功能仍在开发中，请稍后再试。' : 'This feature is still under development.',
            hideStory: t('dd.story.hide_stories', { name: '' }).trim(),
            reportStory: t('dd.story.report_story'),
            mute: t('labels.mute'),
            unmute: t('labels.unmute'),
            verified: locale.value.startsWith('zh') ? '已认证' : 'Verified',
        },
    }));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
