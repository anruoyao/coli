<script setup>
import { ref, reactive, watch, onBeforeUnmount } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';
import { DsButton, DsEmptyState, DsInput, DsSelect, DsSkeleton } from '../design/index.js';
import WorkGrid from './WorkGrid.vue';

const route = useRoute();
const router = useRouter();
const filters = reactive({
    query: String(route.query.q || ''),
    type: String(route.query.type || ''),
    character_id: String(route.query.character || ''),
    series_id: String(route.query.series || ''),
    sort: route.query.sort === 'popular' ? 'popular' : 'latest'
});
const posts = ref([]);
const characters = ref([]);
const series = ref([]);
const catalogError = ref(false);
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

async function catalogEntries(kind) {
    const entries = [];
    let catalogPage = 1;
    let hasMore = true;
    while (hasMore) {
        const response = await colibriAPI().cosplay(kind).params({ per_page: 50, page: catalogPage }).getFrom('');
        entries.push(...response.data.data);
        hasMore = Boolean(response.data.meta?.has_more);
        catalogPage++;
    }
    return entries;
}

async function loadCatalog() {
    catalogError.value = false;
    const results = await Promise.allSettled([catalogEntries('characters'), catalogEntries('series')]);
    if (results[0].status === 'fulfilled') characters.value = results[0].value;
    if (results[1].status === 'fulfilled') series.value = results[1].value;
    catalogError.value = results.some(result => result.status === 'rejected');
}

function resetFilters() {
    Object.assign(filters, { query: '', type: '', character_id: '', series_id: '', sort: 'latest' });
}

watch(filters, () => {
    generation++;
    loading.value = true;
    error.value = false;
    clearTimeout(timer);
    const query = { ...route.query };
    for (const key of ['q', 'type', 'character', 'series', 'sort']) delete query[key];
    if (filters.query) query.q = filters.query;
    if (filters.type) query.type = filters.type;
    if (filters.character_id) query.character = filters.character_id;
    if (filters.series_id) query.series = filters.series_id;
    if (filters.sort !== 'latest') query.sort = filters.sort;
    router.replace({ query });
    timer = setTimeout(() => load(true), 300);
});
watch(() => route.query, query => {
    Object.assign(filters, {
        query: String(query.q || ''), type: String(query.type || ''),
        character_id: String(query.character || ''), series_id: String(query.series || ''),
        sort: query.sort === 'popular' ? 'popular' : 'latest'
    });
});
const removeDeleted = id => { posts.value = posts.value.filter(post => post.id !== id); };
colibriEventBus.on('timeline:post-deleted', removeDeleted);
useInfiniteScroll({ callback: () => { if (!error.value) load(); } });
load(true);
loadCatalog();
onBeforeUnmount(() => {
    generation++;
    clearTimeout(timer);
    colibriEventBus.off('timeline:post-deleted', removeDeleted);
});
</script>

<template>
    <section class="night-explore">
        <header class="night-page-heading">
            <p class="night-eyebrow">{{ $t('pages.community') }}</p>
            <h1>{{ $t('pages.explore_title') }}</h1>
            <p>{{ $t('pages.explore_caption') }}</p>
        </header>
        <form class="night-filters" role="search" @submit.prevent="load(true)">
            <DsInput v-model="filters.query" type="search" :label="$t('pages.search')" :placeholder="$t('pages.search_placeholder')" maxlength="255" />
            <div class="night-filter-row">
                <DsSelect v-model="filters.type" :label="$t('pages.content_type')">
                    <option value="">{{ $t('pages.all_content') }}</option>
                    <option v-for="type in ['image', 'video', 'text', 'gif', 'audio', 'document', 'poll']" :key="type" :value="type">{{ $t(`labels.media_type_labels.${type}`) }}</option>
                </DsSelect>
                <DsSelect v-model="filters.character_id" :label="$t('cosplay.character')">
                    <option value="">{{ $t('pages.all_characters') }}</option>
                    <option v-for="character in characters.filter(item => !filters.series_id || String(item.series_id) === filters.series_id)" :key="character.id" :value="String(character.id)">{{ character.name }}</option>
                </DsSelect>
                <DsSelect v-model="filters.series_id" :label="$t('pages.series')" @update:model-value="filters.character_id = ''">
                    <option value="">{{ $t('pages.all_series') }}</option>
                    <option v-for="entry in series" :key="entry.id" :value="String(entry.id)">{{ entry.name }}</option>
                </DsSelect>
                <DsSelect v-model="filters.sort" :label="$t('pages.sort')" :options="[{ value: 'latest', label: $t('pages.latest') }, { value: 'popular', label: $t('pages.popular') }]" />
            </div>
            <div v-if="catalogError" class="night-feedback night-feedback--error" role="alert">{{ $t('cosplay.error') }} <DsButton size="sm" variant="ghost" @click="loadCatalog">{{ $t('cosplay.retry') }}</DsButton></div>
        </form>
        <div class="night-results-heading" role="status" aria-live="polite">
            <h2>{{ $t('pages.results') }}</h2>
            <span>{{ loading ? $t('cosplay.loading') : $t('pages.result_count', { count: posts.length }) }}</span>
        </div>
        <div v-if="loading" class="night-work-grid" :aria-label="$t('cosplay.loading')">
            <DsSkeleton v-for="item in 6" :key="item" variant="rect" height="260px" :label="$t('cosplay.loading')" />
        </div>
        <WorkGrid v-else-if="posts.length" :posts="posts" :query="filters.query" />
        <DsEmptyState v-else-if="!error" :title="$t('pages.no_results')" :description="$t('pages.no_results_caption')" :action-label="$t('pages.clear_filters')" @action="resetFilters" />
        <div v-if="error" class="night-feedback night-feedback--error" role="alert">
            <p>{{ $t('cosplay.error') }}</p><DsButton variant="secondary" @click="load(posts.length === 0)">{{ $t('cosplay.retry') }}</DsButton>
        </div>
        <div v-else-if="more && !loading" class="night-load-more"><DsButton variant="secondary" :loading="loadingMore" @click="load()">{{ $t('cosplay.load_more') }}</DsButton></div>
        <p v-else-if="!loading && posts.length" class="night-end" role="status">{{ $t('pages.end') }}</p>
    </section>
</template>
