<template>
    <main class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-title-1 font-bold text-lab-pr2">Creator analytics</h1>
            <div class="flex items-center gap-2">
                <button v-for="range in [7, 30]" :key="range" type="button"
                    class="rounded-full border px-4 py-2 text-par-s font-semibold"
                    :class="days === range ? 'border-brand-900 bg-brand-900 text-white' : 'border-bord-pr text-lab-pr'"
                    :disabled="loading" @click="changeRange(range)">
                    {{ range }} days
                </button>
                <button type="button" class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr disabled:opacity-50"
                    :disabled="exporting || loading" @click="downloadCsv">
                    {{ exporting ? 'Preparing…' : 'CSV' }}
                </button>
            </div>
        </header>

        <div v-if="loading" class="space-y-4" aria-label="Loading analytics" aria-busy="true">
            <div class="grid gap-3 sm:grid-cols-3"><div v-for="n in 3" :key="n" class="h-28 animate-pulse rounded-2xl bg-fill-qt"></div></div>
            <div class="grid gap-4 lg:grid-cols-2"><div v-for="n in 4" :key="n" class="h-72 animate-pulse rounded-2xl bg-fill-qt"></div></div>
        </div>

        <div v-else-if="error" class="rounded-2xl border border-red-200 bg-red-50 p-5 text-par-s text-red-800" role="alert">
            {{ error }} <button type="button" class="ml-2 underline" @click="load">Retry</button>
        </div>

        <div v-else-if="!hasData" class="rounded-2xl border border-bord-pr bg-bg-pr px-5 py-16 text-center">
            <h2 class="text-title-3 font-semibold text-lab-pr2">Your analytics are getting started</h2>
            <p class="mx-auto mt-2 max-w-lg text-par-s text-lab-sc">Post views, interactions, and follower changes will appear here after daily aggregation.</p>
        </div>

        <template v-else>
            <section class="grid gap-3 sm:grid-cols-3" aria-label="Performance funnel">
                <article v-for="(step, index) in data.funnel" :key="step.label" class="rounded-2xl border border-bord-pr bg-bg-pr p-4">
                    <p class="text-cap-s text-lab-sc">{{ step.label }}</p>
                    <p class="mt-2 text-title-2 font-bold text-lab-pr2">{{ number(step.value) }}</p>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-fill-qt">
                        <div class="h-full rounded-full bg-brand-900" :style="{ width: funnelWidth(index) + '%' }"></div>
                    </div>
                </article>
            </section>

            <section class="mt-4 grid gap-4 lg:grid-cols-2">
                <article class="rounded-2xl border border-bord-pr bg-bg-pr p-4">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-par-m font-semibold text-lab-pr2">Follower growth</h2>
                        <span class="text-cap-s text-lab-sc">Net followers · {{ days }} days</span>
                    </div>
                    <div class="h-52">
                        <svg class="h-full w-full overflow-visible" viewBox="0 0 700 200" role="img" aria-label="Cumulative net follower growth">
                            <line x1="0" y1="190" x2="700" y2="190" stroke="currentColor" class="text-bord-pr" />
                            <polyline :points="followerLine" fill="none" stroke="currentColor" class="text-brand-900" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <div class="mt-2 flex justify-between text-cap-s text-lab-sc"><span>{{ data.from }}</span><span>{{ data.to }}</span></div>
                </article>

                <article class="rounded-2xl border border-bord-pr bg-bg-pr p-4">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-par-m font-semibold text-lab-pr2">Best posting times</h2>
                        <span class="text-cap-s text-lab-sc">Views by publish time</span>
                    </div>
                    <div class="overflow-x-auto">
                        <div class="min-w-[40rem]">
                            <div class="grid grid-cols-[2.5rem_repeat(24,minmax(0,1fr))] gap-1 text-center text-[10px] text-lab-sc">
                                <span></span><span v-for="hour in 24" :key="hour">{{ hour - 1 }}</span>
                            </div>
                            <div v-for="(row, weekday) in data.heatmap" :key="weekday" class="mt-1 grid grid-cols-[2.5rem_repeat(24,minmax(0,1fr))] gap-1">
                                <span class="flex items-center text-cap-s text-lab-sc">{{ weekdays[weekday] }}</span>
                                <span v-for="(value, hour) in row" :key="hour" class="aspect-square rounded-sm" :title="`${weekdays[weekday]} ${hour}:00 · ${number(value)} views`" :style="heatStyle(value)"></span>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr">
                    <h2 class="border-b border-bord-pr px-4 py-3 text-par-m font-semibold text-lab-pr2">Top posts</h2>
                    <div v-if="!data.top_posts.length" class="px-4 py-10 text-center text-par-s text-lab-sc">No post activity in this period.</div>
                    <div v-for="(post, index) in data.top_posts" :key="post.id" class="flex items-center justify-between gap-4 border-b border-bord-pr px-4 py-3 last:border-0">
                        <div class="min-w-0"><p class="truncate text-par-s font-medium text-lab-pr2">{{ index + 1 }}. {{ post.title }}</p><p class="mt-1 text-cap-s text-lab-sc">{{ number(post.engagement) }} engagements</p></div>
                        <strong class="shrink-0 text-par-s text-lab-pr2">{{ number(post.views) }} views</strong>
                    </div>
                </article>

                <article class="overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr">
                    <h2 class="border-b border-bord-pr px-4 py-3 text-par-m font-semibold text-lab-pr2">Daily performance</h2>
                    <div class="max-h-80 overflow-auto">
                        <table class="w-full text-left text-par-s">
                            <thead class="sticky top-0 bg-bg-pr text-cap-s text-lab-sc"><tr><th class="px-4 py-2">Date</th><th class="px-2 py-2">Views</th><th class="px-2 py-2">Profile</th><th class="px-2 py-2">Engagement</th><th class="px-4 py-2 text-right">Followers</th></tr></thead>
                            <tbody><tr v-for="row in [...data.daily].reverse()" :key="row.date" class="border-t border-bord-pr">
                                <td class="whitespace-nowrap px-4 py-2 text-lab-pr2">{{ row.date }}</td><td class="px-2 py-2">{{ number(row.views) }}</td><td class="px-2 py-2">{{ number(row.profile_views) }}</td><td class="px-2 py-2">{{ number(row.likes + row.comments + row.shares) }}</td><td class="px-4 py-2 text-right">{{ row.followers_delta > 0 ? '+' : '' }}{{ row.followers_delta }}</td>
                            </tr></tbody>
                        </table>
                    </div>
                </article>
            </section>
        </template>
    </main>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { AxiosAuth } from '@/kernel/services/axios/index.js';

const data = ref(null);
const days = ref(7);
const loading = ref(true);
const exporting = ref(false);
const error = ref('');
const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const hasData = computed(() => data.value && (data.value.totals.views + data.value.totals.profile_views + data.value.totals.posts_count + Math.abs(data.value.totals.followers_delta) > 0));
const followerLine = computed(() => {
    const points = data.value?.follower_growth || [];
    if (!points.length) return '';
    const values = points.map((point) => point.net_followers);
    const minimum = Math.min(...values);
    const maximum = Math.max(...values);
    const span = maximum - minimum || 1;
    return values.map((value, index) => `${points.length === 1 ? 350 : index * 700 / (points.length - 1)},${180 - ((value - minimum) / span) * 160}`).join(' ');
});

function number(value) {
    return new Intl.NumberFormat().format(value || 0);
}

function funnelWidth(index) {
    const views = data.value?.funnel[0]?.value || 0;
    return index === 0 ? 100 : views > 0 ? Math.max(3, Math.min(100, data.value.funnel[index].value / views * 100)) : 0;
}

function heatStyle(value) {
    const maximum = Math.max(1, ...data.value.heatmap.flat());
    return { backgroundColor: `rgba(73, 86, 255, ${value ? 0.12 + value / maximum * 0.78 : 0.05})` };
}

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await AxiosAuth.get('v1/creator/analytics', { params: { days: days.value } });
        data.value = response.data.data;
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'Analytics could not be loaded.';
    } finally {
        loading.value = false;
    }
}

async function changeRange(range) {
    if (days.value === range) return;
    days.value = range;
    await load();
}

async function downloadCsv() {
    exporting.value = true;
    try {
        const response = await AxiosAuth.get('v1/creator/analytics/export', { params: { days: days.value }, responseType: 'blob' });
        const url = URL.createObjectURL(response.data);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'creator-analytics.csv';
        link.click();
        URL.revokeObjectURL(url);
    } catch (requestError) {
        error.value = 'CSV export could not be completed.';
    } finally {
        exporting.value = false;
    }
}

onMounted(load);
</script>
