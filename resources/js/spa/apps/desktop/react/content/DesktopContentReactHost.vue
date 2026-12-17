<template>
    <div ref="host" class="react-content-host"></div>
    <Teleport v-if="activeChat" to="body">
        <PrimaryTransition>
            <ChatLauncher
                :user-id="activeChat.userId"
                :payload="{ type: 'product', id: activeChat.productId }"
                @close="chat = null"
            />
        </PrimaryTransition>
    </Teleport>
</template>

<script setup>
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, shallowRef, watch, watchEffect } from 'vue';
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useBookmarksStore } from '@D/store/bookmarks/bookmarks.store.js';
import { useAudioStore } from '@D/store/audio/audio.store.js';
import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { blockConfirmationCopy } from '@D/react/confirmation/user-block';
import BookmarksPage from './bookmarks/BookmarksPage.tsx';
import CollectionDetailPage from './collections/CollectionDetailPage.tsx';
import CollectionIndexPage from './collections/CollectionIndexPage.tsx';
import './collections/collections.css';
import DiscoveryPage from './discovery/DiscoveryPage.tsx';
import './discovery/discovery.css';
import ProductDetailPage from './marketplace/ProductDetailPage.tsx';
import SavedProductsPage from './marketplace/SavedProductsPage.tsx';
import './marketplace/marketplace-content.css';
import ProfilePage from './profile/ProfilePage.tsx';
import './profile/profile.css';
import PublicationDetailPage from './publication/PublicationDetailPage.tsx';
import './publication/publication.css';
import './bookmarks/bookmarks.css';

defineOptions({ inheritAttrs: false });

const ChatLauncher = defineAsyncComponent(() => import('@D/components/inter-ui/chat/ChatLauncher.vue'));

const contentRouteNames = new Set([
    'explore_posts',
    'explore_people',
    'tag_show',
    'marketplace_show',
    'saved_products',
    'profile_index',
    'profile_posts',
    'profile_media',
    'profile_info',
    'profile_collections',
    'bookmarks_index',
    'collections_feed',
    'collection_show',
    'collections_user',
    'publication_index',
]);

const host = shallowRef(null);
const root = shallowRef(null);
const chat = shallowRef(null);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const bookmarks = useBookmarksStore();
const audio = useAudioStore();
const lightbox = useLightboxStore();
const { t, locale } = useI18n({ useScope: 'global' });

const activeChat = computed(() => {
    const target = chat.value;
    return target
        && route.name === 'marketplace_show'
        && route.params.product_id === target.hash
        && auth.userData?.id === target.viewerId
        ? target
        : null;
});

const marketplaceLabels = {
    zh: {
        save: '收藏商品',
        unsave: '取消收藏',
        views: '次浏览',
        openPhotos: '查看商品图片',
        photo: number => `图片 ${number}`,
        verified: '已认证卖家',
    },
    ja: {
        save: '商品を保存',
        unsave: '保存を解除',
        views: '回表示',
        openPhotos: '商品画像を表示',
        photo: number => `画像 ${number}`,
        verified: '認証済みの出品者',
    },
    en: {
        save: 'Save product',
        unsave: 'Remove saved product',
        views: 'views',
        openPhotos: 'Open product photos',
        photo: number => `Photo ${number}`,
        verified: 'Verified seller',
    },
};

const discoveryLabels = () => {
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
        follow: t('labels.follow_button'),
        unfollow: t('labels.unfollow_button'),
        followRequested: t('labels.follow_requested_button'),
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

const bookmarkLabels = () => ({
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

const collectionViewLabels = {
    zh: { layout: '帖子布局', grid: '网格', list: '列表' },
    ja: { layout: '投稿のレイアウト', grid: 'グリッド', list: 'リスト' },
    en: { layout: 'Post layout', grid: 'Grid', list: 'List' },
};

const profilePostLabels = () => ({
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

const profileLabels = () => ({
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
    post: profilePostLabels(),
});

const publicationLabels = () => ({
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
    chinese: locale.value.startsWith('zh'),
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
});

const requestAuth = () => colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath });
const productNotFound = productId => {
    if (route.name === 'marketplace_show' && route.params.product_id === productId) {
        return router.push({ name: 'error_404' });
    }
};

const renderContent = () => {
    if (!root.value || !host.value) return;

    const name = String(route.name || '');

    if (!contentRouteNames.has(name)) {
        root.value.render(null);
        return;
    }

    if (name === 'explore_posts' || name === 'explore_people' || name === 'tag_show') {
        root.value.render(createElement(DiscoveryPage, {
            routeName: name,
            slug: String(route.params.slug || ''),
            routeQuery: { ...route.query },
            fullPath: route.fullPath,
            isGuest: Boolean(auth.isGuest),
            locale: locale.value,
            labels: discoveryLabels(),
            navigate: location => router.push(location),
            replace: location => router.replace(location),
            requestGate: returnTo => colibriEventBus.emit('auth-gate:request', returnTo ? { returnTo } : {}),
            openLightbox: data => lightbox.add(data),
            postLabels: profilePostLabels(),
        }));
        return;
    }

    if (name === 'marketplace_show' || name === 'saved_products') {
        const productId = String(route.params.product_id || '');
        const viewerId = auth.userData?.id;
        const common = {
            key: JSON.stringify([name, productId, auth.authCheck, viewerId]),
            authenticated: auth.authCheck,
            t,
            labels: marketplaceLabels[locale.value.split('-')[0]] || marketplaceLabels.en,
            href: to => router.resolve(to).href,
            navigate: to => router.push(to),
            back: () => window.history.state?.back ? router.back() : router.push({ name: 'marketplace_index' }),
            hasStoreRoute: router.hasRoute('market_store_page'),
            requestAuth,
        };

        if (name === 'saved_products') {
            root.value.render(createElement(SavedProductsPage, common));
            return;
        }

        root.value.render(createElement(ProductDetailPage, {
            ...common,
            productId,
            notFound: productNotFound,
            askSeller: (userId, id) => {
                if (!auth.authCheck) requestAuth();
                else chat.value = { userId, productId: id, hash: productId, viewerId };
            },
            openLightbox: album => lightbox.add(album),
            notify: (kind, message) => {
                if (kind === 'error') window.toastError?.(message);
                else window.toastSuccess?.(message);
            },
        }));
        return;
    }

    if (
        name === 'profile_index'
        || name === 'profile_posts'
        || name === 'profile_media'
        || name === 'profile_info'
        || name === 'profile_collections'
    ) {
        root.value.render(createElement(ProfilePage, {
            profileId: String(route.params.id || ''),
            routeName: name,
            routePath: route.path,
            routeQuery: { ...route.query },
            routeHash: route.hash,
            isGuest: auth.isGuest,
            locale: locale.value,
            labels: profileLabels(),
            navigate: destination => router.push(destination),
            back: () => router.back(),
            requestGate: payload => colibriEventBus.emit('auth-gate:request', payload || {}),
            openLightbox: data => lightbox.add(data),
            updateUser: (key, value) => auth.setProperty(key, value),
        }));
        return;
    }

    if (name === 'bookmarks_index') {
        root.value.render(createElement(BookmarksPage, {
            bookmarks: bookmarks.bookmarks,
            locale: locale.value,
            labels: bookmarkLabels(),
            navigate: destination => router.push(destination),
            requestGate: () => colibriEventBus.emit('auth-gate:request', {}),
            openLightbox: data => lightbox.add(data),
            load: () => bookmarks.fetchBookmarks({ type: 'posts' }),
        }));
        return;
    }

    if (name === 'collections_feed' || name === 'collection_show' || name === 'collections_user') {
        const slug = String(route.params.slug || '');
        const username = name === 'collections_user' ? String(route.params.username || '') : undefined;
        const viewerId = auth.userData?.id ?? null;
        const common = {
            key: JSON.stringify([name, slug, username, viewerId, auth.isGuest]),
            t,
            locale: locale.value,
            href: to => router.resolve(to).href,
            navigate: to => router.push(to),
            back: () => {
                if (window.history.state?.back) return router.back();
                if (username) return router.push({ name: 'profile_index', params: { id: username } });
                return router.push({ name: name === 'collection_show' && !auth.isGuest ? 'collections_feed' : 'home_index' });
            },
            requestAuth: () => colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath }),
        };

        if (name !== 'collection_show') {
            root.value.render(createElement(CollectionIndexPage, {
                ...common,
                username,
                requireLogin: name === 'collections_feed' && auth.isGuest,
            }));
            return;
        }

        root.value.render(createElement(CollectionDetailPage, {
            ...common,
            slug,
            viewerId,
            isGuest: auth.isGuest,
            viewLabels: collectionViewLabels[locale.value.split('-')[0]] || collectionViewLabels.en,
            readerHash: typeof route.query.post === 'string' ? route.query.post : '',
            updateReaderHash: (post, expected) => {
                if (
                    route.name !== 'collection_show'
                    || route.params.slug !== slug
                    || (expected !== undefined && route.query.post !== expected)
                ) {
                    return;
                }
                if (route.query.post === (post || undefined)) return;
                return router.replace({ hash: route.hash, query: { ...route.query, post: post || undefined } });
            },
            notify: (kind, message) => {
                if (kind === 'error') window.toastError?.(message);
                else window.toastSuccess?.(message);
            },
        }));
        return;
    }

    if (name === 'publication_index') {
        const hashId = String(route.params.hash_id || '');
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
            labels: publicationLabels(),
            navigate: to => router.push(to),
            navigatePath: path => router.push(path),
            back: () => {
                if (window.history.state?.back) router.back();
                else router.push({ name: 'home_index' });
            },
            requestGate: () => colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath }),
            emit: (eventName, payload) => colibriEventBus.emit(eventName, payload),
            addLightbox: data => lightbox.add(data),
            playAudio: (media, label) => {
                audio.add(media, label);
                colibriEventBus.emit('soundbar:reinitialize');
            },
            toggleAudio: () => colibriEventBus.emit('soundbar:play'),
            audioDataId: audio.audioData?.id ?? null,
            audioPlaying: Boolean(audio.playerState?.playing),
        }));
        return;
    }

    root.value.render(null);
};

watchEffect(renderContent);

watch(
    () => String(route.name || ''),
    (name, previousName) => {
        if (name === 'bookmarks_index' && name !== previousName) {
            bookmarks.resetBookmarks();
        }
    },
    { immediate: true },
);

watchEffect(() => {
    if (chat.value && !activeChat.value) chat.value = null;
});

onMounted(() => {
    root.value = createRoot(host.value);
});

onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
