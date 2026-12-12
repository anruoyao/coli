<script setup>
import { ref, reactive, watch, onBeforeUnmount, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';
import { DsButton, DsEmptyState } from '../design/index.js';
import WorkGrid from './WorkGrid.vue';
import WorkPlaceholder from './WorkPlaceholder.vue';
import gridIcon from '/resources/assets/ui-icons/line/grid-01.svg?raw';
import listIcon from '/resources/assets/ui-icons/line/layout-alt-02.svg?raw';

const route = useRoute();
const router = useRouter();
const { t, locale } = useI18n();
const filters = reactive({
    query: String(route.query.q || ''),
    type: String(route.query.type || ''),
    sort: route.query.sort === 'popular' ? 'popular' : 'latest'
});
const posts = ref([]);
const viewMode = ref('grid');
const typeOptions = computed(() => [
    { value: '', label: t('pages.all_content') },
    ...['image', 'video', 'text', 'gif', 'audio', 'document', 'poll'].map(type => ({
        value: type,
        label: type === 'text' ? (locale.value.startsWith('zh') ? '文字' : 'Text') : t(`editor.main_menu.${type}.title`)
    }))
]);
const sortOptions = computed(() => [
    { value: 'latest', label: t('pages.latest') },
    { value: 'popular', label: t('pages.popular') }
]);
const viewOptions = computed(() => [
    { value: 'grid', label: t('tag.grid_view'), icon: gridIcon },
    { value: 'list', label: t('tag.list_view'), icon: listIcon }
]);
const hasFilters = computed(() => Boolean(filters.query || filters.type || filters.sort !== 'latest'));
const loading = ref(true);
const loadingMore = ref(false);
const error = ref(false);
const more = ref(true);
let page = 0;
let generation = 0;
let timer;

async function load(reset = false) {
    if (!reset && (loading.value || loadingMore.value || !more.value)) return;
    if (reset) {
        clearTimeout(timer);
        generation++;
        posts.value = [];
        page = 0;
        more.value = true;
        loading.value = true;
        loadingMore.value = false;
    } else loadingMore.value = true;
    const token = generation;
    error.value = false;
    try {
        const response = await colibriAPI().explore().with({ filter: { ...filters, page: page + 1 } }).sendTo('posts');
        if (token !== generation) return;
        const batch = response.data.data;
        const existing = new Set(posts.value.map(post => post.id));
        posts.value.push(...batch.filter(post => !existing.has(post.id)));
        page++;
        more.value = response.data.meta?.has_more ?? batch.length > 0;
    } catch {
        if (token === generation) error.value = true;
    } finally {
        if (token === generation) {
            loading.value = false;
            loadingMore.value = false;
        }
    }
}

function resetFilters() {
    Object.assign(filters, { query: '', type: '', sort: 'latest' });
}

watch(filters, () => {
    generation++;
    loading.value = true;
    error.value = false;
    clearTimeout(timer);
    const query = { ...route.query };
    for (const key of ['q', 'type', 'sort']) delete query[key];
    if (filters.query) query.q = filters.query;
    if (filters.type) query.type = filters.type;
    if (filters.sort !== 'latest') query.sort = filters.sort;
    router.replace({ query });
    timer = setTimeout(() => load(true), 300);
});
watch(() => route.query, query => {
    Object.assign(filters, {
        query: String(query.q || ''), type: String(query.type || ''),
        sort: query.sort === 'popular' ? 'popular' : 'latest'
    });
});
const removeDeleted = id => { posts.value = posts.value.filter(post => post.id !== id); };
colibriEventBus.on('timeline:post-deleted', removeDeleted);
useInfiniteScroll({ callback: () => { if (!error.value) load(); } });
load(true);
onBeforeUnmount(() => {
    generation++;
    clearTimeout(timer);
    colibriEventBus.off('timeline:post-deleted', removeDeleted);
});
</script>

<template>
    <section class="night-explore">
        <form class="night-filters ios-explore-filters" role="search" @submit.prevent="load(true)">
            <label class="explore-query">
                <SvgIcon name="search-lg" classes="size-5" aria-hidden="true" />
                <input v-model="filters.query" type="search" :aria-label="$t('pages.search')" :placeholder="$t('pages.search_placeholder')" />
            </label>
            <div class="explore-types" role="group" :aria-label="$t('pages.content_type')">
                <button v-for="option in typeOptions" :key="option.value" type="button" :aria-pressed="filters.type === option.value" @click="filters.type = option.value">{{ option.label }}</button>
            </div>
        </form>
        <div class="night-results-heading">
            <div class="explore-summary" role="status" aria-live="polite" aria-atomic="true">
                <h2>{{ $t('pages.results') }}</h2>
                <span v-if="loading || posts.length">{{ loading ? $t('pages.loading') : $t('pages.result_count', { count: posts.length }) }}</span>
            </div>
            <div class="explore-sort" role="group" :aria-label="$t('pages.sort')">
                <button v-for="option in sortOptions" :key="option.value" type="button" :aria-pressed="filters.sort === option.value" @click="filters.sort = option.value">{{ option.label }}</button>
            </div>
            <div class="explore-display" role="group" :aria-label="$t('pages.results')">
                <button v-for="option in viewOptions" :key="option.value" type="button" :title="option.label" :aria-label="option.label" :aria-pressed="viewMode === option.value" @click="viewMode = option.value">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true" v-html="option.icon"></svg>
                </button>
            </div>
        </div>
        <WorkPlaceholder v-if="loading" :view="viewMode" />
        <WorkGrid v-else-if="posts.length" :posts="posts" :query="filters.query" :view="viewMode" />
        <DsEmptyState v-else-if="!error" role="status" :title="$t('pages.no_results')" :description="$t('pages.no_results_caption')"
            :action-label="hasFilters ? $t('pages.clear_filters') : ''" @action="resetFilters">
            <template #icon><SvgIcon name="search-lg" classes="size-7" /></template>
        </DsEmptyState>
        <div v-if="error" class="night-feedback night-feedback--error" role="alert">
            <p>{{ $t('pages.error') }}</p><DsButton variant="secondary" @click="load(posts.length === 0)">{{ $t('pages.retry') }}</DsButton>
        </div>
        <div v-else-if="posts.length && more && !loading" class="night-load-more"><DsButton variant="secondary" :loading="loadingMore" @click="load()">{{ $t('pages.load_more') }}</DsButton></div>
        <p v-else-if="!loading && posts.length" class="night-end" role="status">{{ $t('pages.end') }}</p>
    </section>
</template>
