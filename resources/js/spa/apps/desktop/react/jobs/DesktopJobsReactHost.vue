<template>
    <div ref="host" class="react-jobs-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import JobsPage from './JobsPage.tsx';
import JobDetailPage from './JobDetailPage.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const { t, locale } = useI18n({ useScope: 'global' });
const isChinese = () => locale.value.startsWith('zh');

watchEffect(() => {
    if (!root.value || !host.value) return;

    const labels = {
            title: t('job.jobs_title'),
            savedTitle: t('job.bookmarks_title'),
            back: t('pages.back'),
            eyebrow: isChinese() ? '创作者机会' : 'CREATOR OPPORTUNITIES',
            description: isChinese() ? '发现适合你经验与创作方向的机会。' : 'Find opportunities that fit your experience and creative work.',
            savedDescription: t('labels.bookmarks_privacy_description'),
            forYou: t('labels.for_you'),
            search: t('labels.search'),
            searchPlaceholder: isChinese() ? '搜索职位' : 'Search jobs',
            clearSearch: isChinese() ? '清除搜索' : 'Clear search',
            categories: isChinese() ? '职位分类' : 'Job categories',
            createJob: t('job.nav_menu.create_job.title'),
            savedLink: t('job.nav_menu.bookmarks.title'),
            createAndSaved: isChinese() ? '职位操作' : 'Job actions',
            openJob: t('job.jobs_overview'),
            urgent: t('job.urgent_order'),
            incomeFrom: t('job.income_from', { amount: '{amount}' }),
            incomeTo: t('job.income_to', { amount: '{amount}' }),
            remote: t('job.remote_job'),
            office: t('job.office_job'),
            resultCount: isChinese() ? '共 {count} 条' : '{count} results',
            loading: t('labels.loading'),
            loadError: isChinese() ? '职位暂时无法加载' : 'Jobs could not be loaded',
            loadErrorDescription: isChinese() ? '请检查网络后重试。' : 'Check your connection and try again.',
            loadMoreError: isChinese() ? '无法加载更多职位' : 'More jobs could not be loaded',
            retry: t('pages.retry'),
            end: isChinese() ? '已经到底了' : 'You have reached the end',
            noJobs: t('empty_state.empty'),
            noSavedJobs: t('empty_state.jobs.bookmarks'),
            noFilteredJobs: t('empty_state.jobs.filter'),
            emptyDescription: isChinese() ? '调整关键词或分类，再试一次。' : 'Try a different keyword or category.',
            overview: t('job.jobs_overview'),
            apply: t('job.apply_now'),
            viewProfile: t('labels.view_profile'),
            bookmark: t('labels.bookmarks'),
            unbookmark: isChinese() ? '取消收藏' : 'Remove bookmark',
            bookmarked: t('toast.job.job_bookmarked'),
            unbookmarked: t('toast.job.job_unbookmarked'),
            actionFailed: t('pages.error'),
            views: isChinese() ? '浏览量' : 'Views',
            descriptionHeading: t('job.job_description'),
            publishedAt: t('labels.published_at'),
            locationHeading: t('labels.location'),
            seeFull: t('labels.see_full_description'),
            seeLess: t('labels.see_less_description'),
    };
    const navigate = location => router.push(location);
    const pageProps = {
        routeName: String(route.name || ''),
        businessUrl: window.embedder('routes.business_dashboard_index', '#'),
        navigate,
        back: () => router.back(),
        labels,
    };

    if (route.name === 'jobs_show') {
        root.value.render(createElement(JobDetailPage, {
            ...pageProps,
            jobId: String(route.params.job_id || ''),
            openApply: payload => colibriEventBus.emit('job:apply', payload),
        }));
    } else {
        root.value.render(createElement(JobsPage, pageProps));
    }
});

onMounted(() => {
    root.value = createRoot(host.value);
});

onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
