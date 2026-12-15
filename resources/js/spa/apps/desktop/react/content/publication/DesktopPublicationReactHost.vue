<template>
    <div ref="host" class="react-publication-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useAudioStore } from '@D/store/audio/audio.store.js';
import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import PublicationDetailPage from './PublicationDetailPage.tsx';
import './publication.css';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const audio = useAudioStore();
const lightbox = useLightboxStore();
const { t, locale } = useI18n({ useScope: 'global' });
const chinese = () => locale.value.startsWith('zh');

watchEffect(() => {
    if (!root.value || !host.value) return;

    const hashId = String(route.params.hash_id || '');
    const labels = {
        title: t('labels.publication_page_title'),
        comments: t('labels.comments'),
        commentCount: count => t('labels.comment_number', count),
        commentPlaceholder: t('labels.enter_comment_placeholder') + '…',
        leaveComment: t('labels.leave_comment'),
        gateCaption: t('auth.gate_caption'),
        emptyComments: t('empty_state.comments.desc'),
        loadError: t('pages.error'),
        retry: t('pages.retry'),
        loadMore: t('pages.load_more'),
        back: t('pages.back'),
        loading: t('labels.loading'),
        postActions: t('pages.post_actions'),
        like: t('pages.like'),
        addReaction: t('dd.add_reaction'),
        share: t('dd.post.share'),
        copyLink: t('dd.post.copy_link'),
        copyText: t('dd.copy_text'),
        reportPost: t('dd.post.report_post'),
        deletePost: t('dd.post.delete_post'),
        openPost: t('dd.post.open_post'),
        quotePost: t('dd.post.quote_post'),
        mentionAuthor: name => t('dd.post.mention_author', { name }),
        bookmark: t('dd.post.bookmark'),
        unbookmark: t('dd.post.unbookmark'),
        pin: t('dd.post.profile_pin'),
        unpin: t('dd.post.profile_unpin'),
        translate: t('dd.translate'),
        showOriginal: t('labels.show_untranslated'),
        translating: t('labels.translating'),
        showMore: t('labels.show_more'),
        showLess: t('labels.show_less'),
        viewMedia: t('pages.view_media'),
        views: count => t('story.views_number', { n: count }, count),
        publicPoll: t('labels.public_poll'),
        votes: count => t('labels.votes_number', { number: count }),
        activePoll: t('labels.active_poll'),
        finalResults: t('labels.final_results'),
        download: t('labels.download'),
        downloads: count => t('labels.downloads_count', { count }),
        imageFailed: t('pages.image_failed'),
        videoProcessing: t('labels.video_processing'),
        audioProcessing: t('labels.audio_processing'),
        sensitiveTitle: t('labels.sensitive_content.title'),
        sensitiveDescription: t('labels.sensitive_content.description'),
        verifyToView: t('compliance.verify_to_view'),
        report: t('labels.report'),
        reply: t('labels.reply'),
        replyTo: name => t('labels.reply_to_prefix', { name }),
        deleteComment: t('dd.comment.delete_comment'),
        copyComment: t('dd.copy_text'),
        commentDeleted: t('toast.media.comment_deleted'),
        postBookmarked: t('toast.post.bookmarked'),
        postUnbookmarked: t('toast.post.unbookmarked'),
        postCopied: t('toast.post.content_copied'),
        linkCopied: t('toast.post.link_copied'),
        shareCopied: t('toast.share_copied'),
        reportSent: t('toast.report_sent'),
        actionFailed: t('pages.error'),
        error404: t('pages.error'),
        commentWasDeleted: t('labels.comment_was_deleted'),
        allReplies: count => t('labels.all_replies', { n: count }),
        collapseReplies: t('labels.collapse_replies'),
        totalReplies: count => t('labels.total_replies', { n: count }),
        expandReplies: t('labels.expand_replies'),
        viewMoreReplies: count => t('labels.view_more_replies_count', { n: count }),
        repliesLoadFailed: t('labels.replies_load_failed'),
        shareTitle: t('labels.share_post'),
        copy: t('labels.copy_link'),
        commentActions: t('pages.comment_actions'),
        commentsHeading: t('labels.comments'),
        noQuotedPost: t('empty_state.missing_content.quoted_post'),
        ad: t('labels.ad'),
        votesNumber: count => t('labels.votes_number', { number: count }),
        chinese: chinese(),
        collectionAdd: t('collection.add_to_collection'),
        collectionAdded: t('collection.added'),
        collectionFailed: t('collection.action_failed'),
        collectionLoadFailed: t('collection.load_failed'),
        collectionNoCollections: t('collection.no_collections'),
        collectionCreate: t('collection.new_collection'),
        collectionTitle: t('collection.new_title_placeholder'),
        collectionCreateAndAdd: t('collection.create_and_add'),
        collectionPosts: t('collection.posts'),
        cancel: t('labels.cancel'),
        confirmDelete: t('prompt.confirm_prompt_button'),
        deletePostTitle: t('prompt.delete_post.title'),
        deletePostDescription: t('prompt.delete_post.description'),
        deleteCommentTitle: t('prompt.delete_comment.title'),
        deleteCommentDescription: t('prompt.delete_comment.description'),
    };

    root.value.render(createElement(PublicationDetailPage, {
        key: `${hashId}:${locale.value}`,
        hashId,
        path: route.path,
        fullPath: route.fullPath,
        query: { ...route.query },
        routeParams: { ...route.params },
        authCheck: Boolean(auth.authCheck),
        isGuest: Boolean(auth.isGuest),
        user: auth.userData ? {
            id: auth.userData.id,
            name: auth.userData.name,
            username: auth.userData.username,
            avatarUrl: auth.userData.avatar_url,
        } : null,
        locale: locale.value,
        baseUrl: window.embedder('links.base_url', `${window.location.origin}/`),
        sharingOptions: window.embedder('sharing.stories', []),
        labels,
        navigate: to => router.push(to),
        navigatePath: path => router.push(path),
        back: () => {
            if (window.history.state?.back) router.back();
            else router.push({ name: 'home_index' });
        },
        requestGate: () => colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath }),
        emit: (name, payload) => colibriEventBus.emit(name, payload),
        addLightbox: data => lightbox.add(data),
        playAudio: (media, label) => {
            audio.add(media, label);
            colibriEventBus.emit('soundbar:reinitialize');
        },
        toggleAudio: () => colibriEventBus.emit('soundbar:play'),
        audioDataId: audio.audioData?.id ?? null,
        audioPlaying: Boolean(audio.playerState?.playing),
    }));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
