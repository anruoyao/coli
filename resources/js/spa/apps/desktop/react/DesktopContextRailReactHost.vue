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
import { useAdStore } from '@D/store/ad/ad.store.js';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import DesktopContextRail from './DesktopContextRail.tsx';
import { getFollowReadVersion } from './follow-state';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const viewerId = computed(() => authStore.userData?.id ?? null);
const recommendations = shallowRef(null);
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
let recommendationsGeneration = 0;

const updateRecommendations = async id => {
    const generation = ++recommendationsGeneration;
    const readVersion = getFollowReadVersion();
    try {
        const response = await colibriAPI().recommendations().getFrom('follow');
        if (generation === recommendationsGeneration && id === viewerId.value) {
            recommendations.value = { people: response.data.data, readVersion };
        }
    } catch (error) {
        console.warn('Could not refresh desktop follow recommendations', error);
    }
};

const refreshAfterBlock = ({ userId, blocking }) => {
    if (viewerId.value === null) return;

    const current = recommendations.value;
    if (blocking && current) {
        recommendations.value = { ...current, people: current.people.filter(person => String(person.id) !== String(userId)) };
    }
    void updateRecommendations(viewerId.value);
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

watch(viewerId, id => {
    if (recommendationsInterval) {
        clearInterval(recommendationsInterval);
        recommendationsInterval = null;
    }
    recommendations.value = null;
    if (id !== null) {
        void updateRecommendations(id);
        recommendationsInterval = setInterval(() => void updateRecommendations(id), 1000 * 60 * 20);
    }
}, { immediate: true });

watch(showAd, enabled => { void updateAd(enabled); }, { immediate: true });

watchEffect(() => {
    if (!root.value || !host.value) return;

    root.value.render(createElement(DesktopContextRail, {
        viewerId: viewerId.value,
        recommendations: recommendations.value?.people ?? [],
        followReadVersion: recommendations.value?.readVersion ?? 0,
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
        },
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
    }));
});

onMounted(() => {
    root.value = createRoot(host.value);
    colibriEventBus.on('relations:block-changed', refreshAfterBlock);
});

onBeforeUnmount(() => {
    colibriEventBus.off('relations:block-changed', refreshAfterBlock);
    if (adInterval) clearInterval(adInterval);
    if (recommendationsInterval) clearInterval(recommendationsInterval);
    recommendationsGeneration++;
    root.value?.unmount();
    root.value = null;
});
</script>
