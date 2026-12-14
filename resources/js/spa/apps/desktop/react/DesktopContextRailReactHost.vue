<template>
    <div ref="host" class="react-context-rail-host"></div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, shallowRef, watch, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useRecommendStore } from '@D/store/recommend/recommend.store.js';
import { useAdStore } from '@D/store/ad/ad.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import DesktopContextRail from './DesktopContextRail.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const recommendStore = useRecommendStore();
const adStore = useAdStore();
const { t } = useI18n({ useScope: 'global' });
const showAd = computed(() => route.path.startsWith('/marketplace')
    || route.path.startsWith('/jobs')
    || route.path.startsWith('/@')
    || route.path.startsWith('/bookmarks')
    || route.path.startsWith('/collections')
    || route.path.startsWith('/explore/people'));
let adInterval = null;
let recommendationsInterval = null;

const updateRecommendations = async () => {
    try {
        await recommendStore.fetchFollowRecommendations();
    } catch (error) {
        console.warn('Could not refresh desktop follow recommendations', error);
    }
};

const updateAd = async enabled => {
    if (adInterval) {
        clearInterval(adInterval);
        adInterval = null;
    }
    if (!enabled) return;

    if (!adStore.ad) await adStore.fetchAd();
    adInterval = setInterval(() => adStore.fetchAd(), 1000 * 60 * 5);
};

watch(() => authStore.isGuest, isGuest => {
    if (recommendationsInterval) {
        clearInterval(recommendationsInterval);
        recommendationsInterval = null;
    }
    if (!isGuest) {
        if (!recommendStore.followRecommendations.length) void updateRecommendations();
        recommendationsInterval = setInterval(updateRecommendations, 1000 * 60 * 20);
    }
}, { immediate: true });

watch(showAd, enabled => { void updateAd(enabled); }, { immediate: true });

watchEffect(() => {
    if (!root.value || !host.value) return;

    root.value.render(createElement(DesktopContextRail, {
        authenticated: !authStore.isGuest,
        recommendations: recommendStore.followRecommendations.map(user => ({
            ...user,
            meta: user.meta ? {
                ...user.meta,
                relationship: user.meta.relationship ? { ...user.meta.relationship } : user.meta.relationship,
            } : user.meta,
        })),
        ad: adStore.ad ? { ...adStore.ad } : null,
        showAd: showAd.value,
        labels: {
            recommendations: t('labels.follow_recommendations'),
            moreRecommendations: t('labels.more_suggestions'),
            trending: t('tag.trending'),
            loading: t('labels.loading'),
            emptyTags: t('tag.empty'),
            tagError: t('tag.error'),
            retry: t('tag.retry'),
            ad: t('labels.ad'),
            follow: t('labels.follow_button'),
            following: t('labels.unfollow_button'),
            requested: t('labels.follow_requested_button'),
        },
        navigate: location => router.push(location),
        requestGate: () => colibriEventBus.emit('auth-gate:request', {}),
    }));
});

onMounted(() => {
    root.value = createRoot(host.value);
});

onBeforeUnmount(() => {
    if (adInterval) clearInterval(adInterval);
    if (recommendationsInterval) clearInterval(recommendationsInterval);
    root.value?.unmount();
    root.value = null;
});
</script>
