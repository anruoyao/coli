<script setup>
import { ref, reactive, watch, onBeforeUnmount, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { GlassButtonGroup, GlassInput, GlassSelect, GlassTabs } from '@thegw/liquidglass-vue';
import { useRoute, useRouter } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';
import { DsButton, DsEmptyState, DsSkeleton } from '../design/index.js';
import WorkGrid from './WorkGrid.vue';

const route = useRoute();
const router = useRouter();
const { t } = useI18n();
const filters = reactive({
    query: String(route.query.q || ''),
    type: String(route.query.type || ''),
    sort: route.query.sort === 'popular' ? 'popular' : 'latest'
});
const posts = ref([]);
const viewMode = ref('grid');
const typeOptions = computed(() => [
    { value: '', label: t('pages.all_content') },
    ...['image', 'video', 'text', 'gif', 'audio', 'document', 'poll'].map(type => ({ value: type, label: t(`labels.media_type_labels.${type}`) }))
]);
const sortOptions = computed(() => [
    { value: 'latest', label: t('pages.latest') },
    { value: 'popular', label: t('pages.popular') }
]);
const viewOptions = [
    { value: 'grid', label: 'Grid' },
    { value: 'list', label: 'List' }
];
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
        <header class="night-page-heading ios-page-heading">
            <h1>{{ $t('pages.explore_title') }}</h1>
            <p>{{ $t('pages.explore_caption') }}</p>
        </header>
        <form class="night-filters ios-explore-filters" role="search" @submit.prevent="load(true)">
            <GlassInput v-model="filters.query" type="search" :label="$t('pages.search')" :placeholder="$t('pages.search_placeholder')" />
            <div class="ios-explore-filter-row">
                <GlassTabs
                    :model-value="filters.type"
                    :options="typeOptions"
                    :label="$t('pages.content_type')"
                    size="md"
                    class="ios-tabs ios-explore-tabs"
                    highlight-class-name="ios-tab-selection"
                    @update:model-value="filters.type = $event || ''"
                />
                <GlassSelect v-model="filters.sort" :label="$t('pages.sort')" :options="sortOptions" />
                <GlassButtonGroup :options="viewOptions" :label="$t('pages.results')" size="md" @select="viewMode = $event" />
            </div>
        </form>
        <div class="night-results-heading" role="status" aria-live="polite">
            <h2>{{ $t('pages.results') }}</h2>
            <span>{{ loading ? $t('pages.loading') : $t('pages.result_count', { count: posts.length }) }}</span>
        </div>
        <div v-if="loading" class="night-work-grid" :aria-label="$t('pages.loading')">
            <DsSkeleton v-for="item in 6" :key="item" variant="rect" height="260px" :label="$t('pages.loading')" />
        </div>
        <WorkGrid v-else-if="posts.length" :posts="posts" :query="filters.query" :view="viewMode" />
        <DsEmptyState v-else-if="!error" :title="$t('pages.no_results')" :description="$t('pages.no_results_caption')" :action-label="$t('pages.clear_filters')" @action="resetFilters" />
        <div v-if="error" class="night-feedback night-feedback--error" role="alert">
            <p>{{ $t('pages.error') }}</p><DsButton variant="secondary" @click="load(posts.length === 0)">{{ $t('pages.retry') }}</DsButton>
        </div>
        <div v-else-if="more && !loading" class="night-load-more"><DsButton variant="secondary" :loading="loadingMore" @click="load()">{{ $t('pages.load_more') }}</DsButton></div>
        <p v-else-if="!loading && posts.length" class="night-end" role="status">{{ $t('pages.end') }}</p>
    </section>
</template>
