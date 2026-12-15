<template>
    <div ref="host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import CollectionIndexPage from './CollectionIndexPage.tsx';
import CollectionDetailPage from './CollectionDetailPage.tsx';
import './collections.css';

defineOptions({ inheritAttrs: false });

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { t, locale } = useI18n({ useScope: 'global' });
const viewLabels = {
    zh: { layout: '帖子布局', grid: '网格', list: '列表' },
    ja: { layout: '投稿のレイアウト', grid: 'グリッド', list: 'リスト' },
    en: { layout: 'Post layout', grid: 'Grid', list: 'List' },
};

watchEffect(() => {
    if (!root.value) return;
    const name = route.name;
    if (!['collections_feed', 'collection_show', 'collections_user'].includes(name)) {
        root.value.render(null);
        return;
    }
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
        root.value.render(createElement(CollectionIndexPage, { ...common, username, requireLogin: name === 'collections_feed' && auth.isGuest }));
        return;
    }
    root.value.render(createElement(CollectionDetailPage, {
        ...common,
        slug,
        viewerId,
        isGuest: auth.isGuest,
        viewLabels: viewLabels[locale.value.split('-')[0]] || viewLabels.en,
        readerHash: typeof route.query.post === 'string' ? route.query.post : '',
        updateReaderHash: (post, expected) => {
            if (route.name !== 'collection_show' || route.params.slug !== slug || (expected !== undefined && route.query.post !== expected)) return;
            if (route.query.post === (post || undefined)) return;
            return router.replace({ hash: route.hash, query: { ...route.query, post: post || undefined } });
        },
        notify: (kind, message) => {
            if (kind === 'error') window.toastError?.(message);
            else window.toastSuccess?.(message);
        },
    }));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
