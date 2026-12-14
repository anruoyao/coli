<template>
    <div ref="host" class="react-search-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import SearchPage from './SearchPage.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const { t, locale } = useI18n({ useScope: 'global' });

watchEffect(() => {
    if (!root.value || !host.value) return;

    root.value.render(createElement(SearchPage, {
        routeQuery: { ...route.query },
        locale: locale.value,
        navigate: location => router.push(location),
        replace: location => router.replace(location),
        back: () => router.back(),
        labels: {
            search: t('pages.search'),
            placeholder: t('pages.search_placeholder'),
            close: t('pages.search_close'),
            suggestions: t('pages.search_suggestion'),
            explore: t('labels.explore'),
            all: t('pages.search_all'),
            posts: t('pages.search_posts'),
            users: t('pages.search_users'),
            tags: t('pages.search_tags'),
            collections: t('pages.search_collections'),
            filters: t('pages.search_filters'),
            time: t('pages.search_time'),
            anyTime: t('pages.search_any_time'),
            day: t('pages.search_day'),
            week: t('pages.search_week'),
            month: t('pages.search_month'),
            year: t('pages.search_year'),
            engagement: t('pages.search_engagement'),
            anyEngagement: t('pages.search_any_engagement'),
            interactions10: t('pages.search_interactions_10'),
            interactions50: t('pages.search_interactions_50'),
            interactions100: t('pages.search_interactions_100'),
            sort: t('pages.sort'),
            relevance: t('pages.search_relevance'),
            latest: t('pages.latest'),
            includeNsfw: t('pages.search_include_nsfw'),
            minimum: t('pages.search_minimum'),
            recent: t('pages.search_recent'),
            clearRecent: t('pages.search_clear_recent'),
            results: t('pages.results'),
            hot: t('pages.search_hot'),
            count: locale.value.startsWith('zh') ? '共 {count} 条' : '{count} results',
            loading: t('pages.loading'),
            empty: t('pages.search_empty'),
            emptyCaption: t('pages.search_empty_caption'),
            error: t('pages.error'),
            retry: t('pages.retry'),
            loadMore: t('pages.load_more'),
        },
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
