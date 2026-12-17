<template>
    <div ref="host" class="react-profile-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { blockConfirmationCopy } from '@D/react/confirmation/user-block';
import ProfilePage from './ProfilePage.tsx';
import './profile.css';

defineOptions({ inheritAttrs: false });

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const lightbox = useLightboxStore();
const { t, locale } = useI18n({ useScope: 'global' });

const fill = (value, values) => Object.entries(values).reduce(
    (result, [key, item]) => result.replaceAll(`{${key}}`, String(item)),
    value,
);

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

const labels = () => ({
    tabs: {
        posts: t('labels.posts'),
        media: t('labels.media'),
        info: t('labels.info'),
        collections: t('collection.title'),
    },
    back: t('pages.back'),
    error: t('pages.error'),
    retry: t('pages.retry'),
    loading: t('labels.loading'),
    loadMore: t('labels.load_more'),
    viewAvatar: t('pages.view_avatar'),
    viewCover: t('pages.view_cover'),
    information: t('labels.information'),
    contacts: t('labels.contacts'),
    joinDate: t('labels.join_date'),
    location: t('labels.location'),
    birthDate: t('labels.birth_date'),
    age: t('labels.age'),
    gender: t('labels.gender'),
    phone: t('labels.phone'),
    profileUnavailable: t('labels.profile_unavailable'),
    profilePrivateInfo: t('labels.profile_private_info_hiding'),
    lastSeen: time => t('labels.last_seen_ago', { time }),
    yearsOld: age => t('labels.years_old', { n: age }, age),
    joinedAt: date => t('labels.joined_at_date', { date }),
    followersCount: count => t('labels.followers_count', count),
    followingCount: count => t('labels.following_count', count),
    postsCount: count => t('labels.posts_count', count),
    editProfile: t('labels.edit_profile'),
    follow: t('labels.follow_button'),
    unfollow: t('labels.unfollow_button'),
    requested: t('labels.follow_requested_button'),
    sendMessage: t('labels.send_message'),
    profileActions: t('pages.profile_actions'),
    copyLink: t('dd.user.copy_link'),
    copied: t('toast.profile_link_copied'),
    about: t('dd.user.about'),
    mention: username => t('dd.user.mention', { username }),
    mute: username => t('dd.user.mute', { username }),
    unmute: username => t('dd.user.unmute', { username }),
    block: username => t('dd.user.block', { username }),
    unblock: username => t('dd.user.unblock', { username }),
    blockConfirmation: (blocking, username) => blockConfirmationCopy(t, blocking, username),
    report: username => t('dd.user.report', { username }),
    sanction: t('dd.user.apply_sanctions'),
    sanctionConfirmation: username => ({
        title: t('prompt.delete_user.title', { user: `@${username}` }),
        description: t('prompt.delete_user.description'),
        confirmLabel: t('prompt.delete_user.confirm'),
        cancelLabel: t('labels.cancel'),
    }),
    settings: t('labels.account_settings'),
    uploadAvatar: t('labels.upload_avatar'),
    uploadCover: t('labels.upload_cover'),
    accountSettings: t('labels.account_settings'),
    uploadFailed: t('pages.upload_failed'),
    onlyVerified: t('labels.only_verified_people'),
    noFollowers: name => t('labels.user_no_followers', { name }),
    noVerifiedFollowers: name => t('labels.user_no_verified_followers', { name }),
    noFollowing: name => t('labels.user_no_following', { name }),
    noVerifiedFollowing: name => t('labels.user_no_verified_following', { name }),
    noPosts: t('empty_state.profile.posts.desc'),
    noMedia: t('empty_state.profile.media.desc'),
    noCollections: t('collection.empty'),
    collectionsLoadFailed: t('collection.load_failed'),
    collectionRetry: t('collection.retry'),
    collectionPosts: t('collection.posts'),
    collectionFollowers: t('collection.followers'),
    collectionFollowing: t('collection.following'),
    collectionVisibility: value => t(`collection.visibility.${value}`),
    reviews: t('labels.reviews_number', 2),
    member: locale.value.startsWith('zh') ? '会员' : 'Member',
    post: postLabels(),
});

watchEffect(() => {
    if (!root.value || !host.value) return;
    const routeName = String(route.name || 'profile_posts');
    const routeQuery = { ...route.query };
    root.value.render(createElement(ProfilePage, {
        profileId: String(route.params.id || ''),
        routeName,
        routePath: route.path,
        routeQuery,
        routeHash: route.hash,
        isGuest: auth.isGuest,
        locale: locale.value,
        labels: labels(),
        navigate: destination => router.push(destination),
        back: () => router.back(),
        requestGate: payload => colibriEventBus.emit('auth-gate:request', payload || {}),
        openLightbox: data => lightbox.add(data),
        updateUser: (key, value) => auth.setProperty(key, value),
    }));
});

onMounted(() => {
    root.value = createRoot(host.value);
});

onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
