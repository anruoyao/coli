<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import FocusSearch from './FocusSearch.vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import SolidTabs from '../design/SolidTabs.vue';

const route = useRoute();
const { t } = useI18n();
const router = useRouter();
const filters = reactive({
    query: String(route.query.q || ''),
    type: ['all', 'posts', 'users', 'tags', 'collections'].includes(route.query.type) ? String(route.query.type) : 'all',
    sort: route.query.sort === 'latest' ? 'latest' : 'relevance',
    time: ['day', 'week', 'month', 'year'].includes(route.query.time) ? String(route.query.time) : 'any',
    engagement: ['10', '50', '100'].includes(String(route.query.engagement)) ? String(route.query.engagement) : 'any',
    nsfw: route.query.nsfw === '1'
});
const results = ref([]);
const draftQuery = ref(filters.query);
const suggesting = ref(false);
const suggestions = ref([]);
const recentSearches = ref([]);
const loading = ref(true);
const loadingMore = ref(false);
const hasMore = ref(false);
const error = ref(false);
const queryTooShort = ref(false);
const page = ref(1);
const resultCount = ref(0);
const groupedResults = computed(() => ['posts', 'users', 'tags', 'collections']
    .map(type => ({ type, items: results.value.filter(item => item.type === type) }))
    .filter(group => group.items.length));
const typeOptions = computed(() => ['all', 'posts', 'users', 'tags', 'collections']
    .map(type => ({ value: type, label: typeLabel(type) })));
const timeOptions = computed(() => [
    { value: 'any', label: t('pages.search_any_time') },
    { value: 'day', label: t('pages.search_day') },
    { value: 'week', label: t('pages.search_week') },
    { value: 'month', label: t('pages.search_month') },
    { value: 'year', label: t('pages.search_year') }
]);
const engagementOptions = computed(() => [
    { value: 'any', label: t('pages.search_any_engagement') },
    { value: '10', label: t('pages.search_interactions_10') },
    { value: '50', label: t('pages.search_interactions_50') },
    { value: '100', label: t('pages.search_interactions_100') }
]);
const sortOptions = computed(() => [
    { value: 'relevance', label: t('pages.search_relevance') },
    { value: 'latest', label: t('pages.latest') }
]);
const searchItems = computed(() => suggestions.value.map(suggestion => ({
    value: suggestion.title,
    label: suggestion.title,
    description: typeLabel(suggestion.type)
})));

let generation = 0;
let suggestGeneration = 0;
let suggestTimer;
let mounted = false;

function currentParams(nextPage = 1) {
    return {
        q: filters.query.trim(),
        type: filters.type,
        sort: filters.sort,
        time: filters.time,
        engagement: filters.engagement,
        nsfw: filters.nsfw ? 1 : 0,
        page: nextPage
    };
}

function updateUrl() {
    const query = {};
    const params = currentParams();
    for (const key of ['q', 'type', 'sort', 'time', 'engagement', 'nsfw']) {
        const value = params[key];
        const defaultValue = { type: 'all', sort: 'relevance', time: 'any', engagement: 'any', nsfw: 0 }[key];
        if (value !== '' && value !== defaultValue) query[key] = value;
    }
    router.replace({ query });
}

async function load(reset = false) {
    const query = filters.query.trim();
    if (Array.from(query).length === 1) {
        queryTooShort.value = true;
        if (reset) {
            generation++;
            results.value = [];
            resultCount.value = 0;
            hasMore.value = false;
        }
        loading.value = false;
        loadingMore.value = false;
        return;
    }
    queryTooShort.value = false;

    if (reset) {
        generation++;
        results.value = [];
        page.value = 1;
        hasMore.value = false;
        loading.value = true;
        loadingMore.value = false;
    } else {
        if (loading.value || loadingMore.value || !hasMore.value) return;
        loadingMore.value = true;
    }

    const token = generation;
    error.value = false;
    updateUrl();

    try {
        const response = await colibriAPI().search().params(currentParams(reset ? 1 : page.value + 1)).getFrom('');
        if (token !== generation) return;
        const payload = response.data;
        const incoming = payload.data || [];
        results.value = reset ? incoming : [...results.value, ...incoming];
        resultCount.value = results.value.length;
        page.value = payload.meta?.current_page || (reset ? 1 : page.value + 1);
        hasMore.value = Boolean(payload.meta?.has_more);
    } catch {
        if (token === generation) error.value = true;
    } finally {
        if (token === generation) {
            loading.value = false;
            loadingMore.value = false;
        }
    }
}

function saveRecentSearch() {
    const query = filters.query.trim();
    if (!query) return;
    const next = [query, ...recentSearches.value.filter(item => item !== query)].slice(0, 6);
    recentSearches.value = next;
    try {
        localStorage.setItem('mariawk.search.recent', JSON.stringify(next));
    } catch {
        return;
    }
}

function submitSearch() {
    filters.query = draftQuery.value;
    suggesting.value = false;
    clearTimeout(suggestTimer);
    suggestGeneration++;
    saveRecentSearch();
    suggestions.value = [];
    load(true);
}

function useSearchTerm(query) {
    draftQuery.value = query;
    submitSearch();
}

function clearRecentSearches() {
    recentSearches.value = [];
    try {
        localStorage.removeItem('mariawk.search.recent');
    } catch {
        return;
    }
}

function clearQuery() {
    suggesting.value = false;
    filters.query = draftQuery.value = '';
    suggestions.value = [];
    nextTick(() => document.querySelector('.search-glass-control input')?.focus());
    load(true);
}

function closeSearch() {
    if (window.history.length > 1) router.back();
    else router.push({ name: 'home_index' });
}

function fragments(text) {
    const value = String(text || '');
    const query = filters.query.trim();
    if (!query) return [{ text: value, match: false }];
    const normalized = value.toLocaleLowerCase();
    const needle = query.toLocaleLowerCase();
    const parts = [];
    let offset = 0;
    let position = normalized.indexOf(needle, offset);
    while (position !== -1) {
        if (position > offset) parts.push({ text: value.slice(offset, position), match: false });
        parts.push({ text: value.slice(position, position + query.length), match: true });
        offset = position + query.length;
        position = normalized.indexOf(needle, offset);
    }
    if (offset < value.length) parts.push({ text: value.slice(offset), match: false });
    return parts.length ? parts : [{ text: value, match: false }];
}

function typeLabel(type) {
    return t(`pages.search_${type}`);
}

function setQuery(value) {
    draftQuery.value = String(value || '').slice(0, 255);
    suggesting.value = !!draftQuery.value;
}

watch(draftQuery, query => {
    clearTimeout(suggestTimer);
    const normalized = query.trim();
    if (!suggesting.value || Array.from(normalized).length < 2) {
        suggestions.value = [];
        return;
    }
    const token = ++suggestGeneration;
    suggestTimer = setTimeout(async () => {
        try {
            const response = await colibriAPI().search().params({ q: normalized }).getFrom('suggest');
            if (token === suggestGeneration && draftQuery.value.trim() === normalized) {
                suggestions.value = response.data.data || [];
            }
        } catch {
            if (token === suggestGeneration) suggestions.value = [];
        }
    }, 220);
});

watch(() => [filters.type, filters.sort, filters.time, filters.engagement, filters.nsfw], () => {
    if (!mounted) return;
    suggesting.value = false;
    filters.query = draftQuery.value;
    load(true);
});

watch(() => route.query, query => {
    filters.query = draftQuery.value = String(query.q || '');
    filters.type = ['all', 'posts', 'users', 'tags', 'collections'].includes(query.type) ? String(query.type) : 'all';
    filters.sort = query.sort === 'latest' ? 'latest' : 'relevance';
    filters.time = ['day', 'week', 'month', 'year'].includes(query.time) ? String(query.time) : 'any';
    filters.engagement = ['10', '50', '100'].includes(String(query.engagement)) ? String(query.engagement) : 'any';
    filters.nsfw = query.nsfw === '1';
});

onMounted(() => {
    try {
        const stored = localStorage.getItem('mariawk.search.recent');
        if (stored) {
            recentSearches.value = JSON.parse(stored).filter(item => typeof item === 'string').slice(0, 6);
        }
    } catch {
        clearRecentSearches();
    }
    mounted = true;
    nextTick(() => document.querySelector('.search-glass-control input')?.focus());
    load(true);
});

onBeforeUnmount(() => {
    generation++;
    suggestGeneration++;
    clearTimeout(suggestTimer);
});
</script>

<template>
    <main class="night-page night-search-page" @keydown.esc="!$event.defaultPrevented && closeSearch()">
        <header class="search-header">
            <button type="button" class="search-close" :aria-label="$t('pages.search_close')" @click="closeSearch"><SvgIcon name="chevron-left" classes="size-5" /></button>
            <form class="search-form" role="search" @submit.prevent="submitSearch()"
                @focusout="!$event.currentTarget.contains($event.relatedTarget) && (suggesting = false)">
                <FocusSearch
                    :model-value="draftQuery"
                    :layers="[{ value: 'suggestions', label: $t('pages.search_suggestion'), items: searchItems }]"
                    :label="$t('pages.search')"
                    :placeholder="$t('pages.search_placeholder')"
                    :suggest="suggesting"
                    :filter-locally="false"
                    class="search-glass-control"
                    @update:model-value="setQuery"
                    @select="term => nextTick(() => useSearchTerm(term))"
                />
                <button v-if="draftQuery" type="button" class="search-clear" :aria-label="$i18n.locale.startsWith('zh') ? '清空搜索' : 'Clear search'" @click="clearQuery"><SvgIcon name="x" classes="size-5" /></button>
                <button v-glass="{ material: 'tinted', pull: false }" type="submit" class="search-submit"><span>{{ $t('labels.search') }}</span></button>
            </form>
        </header>

        <div class="search-filter-bar">
            <div class="search-tabs-container">
                <SolidTabs v-model="filters.type" :options="typeOptions" :label="$t('pages.search_all')" class="search-tabs" />
            </div>
            <RouterLink to="/explore/posts" class="search-explore-link">{{ $t('labels.explore') }}</RouterLink>
        </div>

        <section class="search-controls" :aria-label="$t('pages.search_filters')">
            <select v-model="filters.time" :aria-label="$t('pages.search_time')">
                <option v-for="option in timeOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
            <select v-model="filters.engagement" :aria-label="$t('pages.search_engagement')">
                <option v-for="option in engagementOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
            <select v-model="filters.sort" :aria-label="$t('pages.sort')">
                <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
            <label class="search-nsfw"><input type="checkbox" v-model="filters.nsfw">{{ $t('pages.search_include_nsfw') }}</label>
        </section>

        <p v-if="queryTooShort" class="search-feedback" role="status">{{ $t('pages.search_minimum') }}</p>

        <section v-if="!filters.query.trim() && recentSearches.length" class="search-recent">
            <div><h2>{{ $t('pages.search_recent') }}</h2><button type="button" @click="clearRecentSearches">{{ $t('pages.search_clear_recent') }}</button></div>
            <button v-for="item in recentSearches" :key="item" type="button" class="search-recent-chip" @click="useSearchTerm(item)">{{ item }}</button>
        </section>

        <div class="search-results-heading ios-section-heading" role="status" aria-live="polite">
            <h1>{{ filters.query.trim() ? $t('pages.results') : $t('pages.search_hot') }}</h1>
            <span v-if="!loading">{{ $t('pages.search_count', { count: resultCount }) }}</span>
        </div>

        <div v-if="loading" class="search-skeletons" role="status" :aria-label="$t('pages.loading')" aria-busy="true">
            <div v-for="item in 6" :key="item" class="search-skeleton"><span></span><div><i></i><i></i></div></div>
        </div>
        <template v-else-if="results.length">
            <section v-for="group in groupedResults" :key="group.type" class="search-group ios-section">
                <h2>{{ typeLabel(group.type) }} <span>{{ group.items.length }}</span></h2>
                <article v-for="item in group.items" :key="`${item.type}-${item.id}`" class="search-result">
                    <RouterLink :to="item.url" class="search-result-link">
                        <img v-if="item.cover || item.avatar_url" :src="item.cover || item.avatar_url" :alt="''" class="search-result-image" loading="lazy" decoding="async" width="80" height="80">
                        <div v-else class="search-result-image search-result-image--empty">
                            <SvgIcon v-if="item.type === 'collections'" type="line" name="folder-code" classes="size-6" />
                            <SvgIcon v-else :name="item.type === 'tags' ? 'hash-02' : 'search-lg'" classes="size-6" />
                        </div>
                        <div class="search-result-copy">
                            <span class="search-result-type">{{ typeLabel(item.type) }}</span>
                            <h3><template v-for="(part, index) in fragments(item.title)" :key="index"><mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template></template></h3>
                            <p><template v-for="(part, index) in fragments(item.snippet || item.summary)" :key="index"><mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template></template></p>
                            <small v-if="item.author?.username">@{{ item.author.username }}</small>
                            <small v-else-if="item.owner?.username">@{{ item.owner.username }}</small>
                            <small v-else-if="item.username">@{{ item.username }}</small>
                        </div>
                    </RouterLink>
                </article>
            </section>
        </template>
        <section v-else-if="!error" class="search-empty">
            <span aria-hidden="true"><SvgIcon type="solid" name="search-lg" classes="size-icon-normal"></SvgIcon></span>
            <h2>{{ $t('pages.search_empty') }}</h2>
            <p>{{ $t('pages.search_empty_caption') }}</p>
        </section>
        <div v-if="error" class="search-error" role="alert">
            <p>{{ $t('pages.error') }}</p><button type="button" @click="load(results.length === 0)">{{ $t('pages.retry') }}</button>
        </div>
        <div v-if="hasMore && !loading && !error" class="search-load-more">
            <button type="button" :disabled="loadingMore" @click="load()">{{ loadingMore ? $t('pages.loading') : $t('pages.load_more') }}</button>
        </div>
    </main>
</template>

<style scoped>
.night-search-page { width: 100%; max-width: 1100px; min-height: 100%; margin-inline: auto; padding-bottom: max(var(--ds-space-12), env(safe-area-inset-bottom)); }
.search-header { position: sticky; top: 0; z-index: 20; display: flex; align-items: center; gap: 12px; padding: 2px 24px; background: var(--ds-bg-0); border-bottom: 1px solid var(--ds-border); }
.search-header button { display: grid; place-items: center; min-width: 44px; }
.search-close { width: 44px; min-height: 44px; flex: 0 0 44px; border-radius: 12px; color: var(--ds-text-secondary); font-size: 24px; cursor: pointer; }
.search-form { position: relative; display: flex; align-items: center; flex: 1; min-width: 0; gap: 8px; }
.search-glass-control { flex: 1; min-width: 0; }
.search-collapsed { overflow: clip; border-radius: 24px; }
.search-collapsed :deep([role='listbox']) { visibility: hidden; }
.search-glass-control :deep([data-glass-host]) { min-height: 48px; width: 100%; color: var(--ds-text-primary); }
.search-clear { min-width: 44px; min-height: 44px; color: var(--ds-text-secondary); font-size: 22px; }
.search-submit, .search-load-more button, .search-error button { min-height: 44px; padding: 0 16px; color: var(--ds-text-primary); background: var(--ds-bg-2); border: 1px solid var(--ds-border); border-radius: 12px; cursor: pointer; }
.search-filter-bar { display: flex; align-items: center; gap: 12px; padding: 12px 24px 0; }
.search-tabs-container { display: flex; flex: 1; min-width: 0; overflow-x: auto; scrollbar-width: none; }
.search-tabs-container :deep(.search-tabs) { width: max-content; min-width: 100%; }
.search-tabs-container :deep([data-slot="segmented-control-item"]) { flex: 1 0 auto; }
.search-explore-link { display: inline-flex; align-items: center; min-height: 44px; padding: 0 12px; color: var(--ds-accent); white-space: nowrap; }
.search-controls { display: flex; align-items: center; overflow-x: auto; gap: 12px; padding: 12px 24px; border-bottom: 1px solid var(--ds-border); }
.search-controls > * { flex: none; min-height: 44px; white-space: nowrap; }
.search-controls select { padding: 0 8px; background: var(--ds-surface); color: var(--ds-text-primary); border: 1px solid var(--ds-border); border-radius: 8px; }
.search-nsfw { display: flex; gap: 8px; align-items: center; margin-left: auto; cursor: pointer; }
.search-nsfw input { appearance: auto; width: 18px; height: 18px; accent-color: var(--ds-accent); }
.search-recent { padding: 20px 24px; border-bottom: 1px solid var(--ds-border); }
.search-recent > div { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; }
.search-recent h2, .search-results-heading h1 { font-weight: 650; }
.search-recent > div button { min-height: 44px; color: var(--ds-accent); font-size: var(--ds-font-caption); }
.search-recent-chip { min-height: 44px; max-width: 100%; overflow-wrap: anywhere; margin: 0 8px 8px 0; padding: 0 14px; color: var(--ds-text-secondary); background: var(--ds-bg-1); border: 1px solid var(--ds-border); border-radius: 8px; }
.search-feedback { padding: 8px 24px; color: var(--ds-danger); font-size: var(--ds-font-caption); }
.search-results-heading { display: flex; justify-content: space-between; align-items: baseline; padding: 24px 24px 12px; }
.search-results-heading span { color: var(--ds-text-muted); font-size: var(--ds-font-caption); }
.search-group { padding: 0 24px; }
.search-group > h2 { display: flex; align-items: center; gap: 8px; margin: 16px 0 8px; font-size: var(--ds-font-body); font-weight: 600; }
.search-group > h2 span { color: var(--ds-text-muted); font-size: var(--ds-font-caption); font-weight: 400; }
.search-result { overflow: hidden; margin-bottom: 8px; background: var(--ds-surface); border: 1px solid var(--ds-border); border-radius: 16px; }
.search-result-link { display: flex; align-items: center; gap: 16px; min-height: 112px; padding: 12px; }
.search-result-image { width: 80px; height: 80px; flex: 0 0 80px; object-fit: cover; background: var(--ds-bg-2); border-radius: 12px; }
.search-result-image--empty { display: grid; place-items: center; color: var(--ds-accent); font-size: var(--ds-font-h3); }
.search-result-copy { min-width: 0; }
.search-result-type { color: var(--ds-text-secondary); font-size: var(--ds-font-caption); }
.search-result-copy h3 { overflow: hidden; margin-top: 4px; color: var(--ds-text-primary); font-size: var(--ds-font-body); font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
.search-result-copy p { display: -webkit-box; overflow: hidden; margin-top: 4px; color: var(--ds-text-secondary); font-size: var(--ds-font-caption); line-height: var(--ds-leading-caption); -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
.search-result-copy small { display: inline-block; margin-top: 4px; margin-right: 8px; color: var(--ds-text-secondary); font-size: var(--ds-font-caption); }
.search-result-copy mark { color: var(--ds-accent); background: var(--ds-accent-subtle); }
.search-skeleton { display: flex; align-items: center; gap: 16px; min-height: 112px; margin: 0 24px; border-bottom: 1px solid var(--ds-border); }
.search-skeleton > span { width: 80px; height: 80px; flex: 0 0 80px; background: var(--ds-bg-2); border-radius: 12px; animation: search-pulse 1.2s ease-in-out; }
.search-skeleton > div { display: grid; flex: 1; gap: 12px; }
.search-skeleton i { height: 12px; background: var(--ds-bg-2); border-radius: 4px; animation: search-pulse 1.2s ease-in-out; }
.search-skeleton i:last-child { width: 65%; }
.search-empty { display: grid; justify-items: center; padding: 64px 24px; color: var(--ds-text-secondary); text-align: center; }
.search-empty > span { margin-bottom: 12px; color: var(--ds-accent); }
.search-empty h2 { color: var(--ds-text-primary); font-weight: 600; }
.search-empty p { margin-top: 8px; font-size: var(--ds-font-caption); }
.search-error { display: flex; justify-content: center; align-items: center; gap: 16px; padding: 24px; color: var(--ds-danger); }
.search-load-more { display: flex; justify-content: center; padding: 32px; }
.search-load-more button:disabled { opacity: .6; cursor: wait; }
@keyframes search-pulse { 50% { opacity: .45; } }
#colibriplus-mobile-app .search-glass-control :deep(.glass-search-field) {
    display: flex;
    align-items: center;
    gap: 8px;
    padding-inline: 14px;
    border-radius: 24px;
}
#colibriplus-mobile-app .search-glass-control :deep(.glass-search-field > svg) {
    display: block;
    width: 20px;
    height: 20px;
    flex: none;
}
#colibriplus-mobile-app .search-glass-control :deep(.glass-search-field > input) {
    -webkit-appearance: none;
    appearance: none;
    display: block;
    width: 100%;
    min-width: 0;
    height: 44px;
    flex: 1 1 auto;
    padding: 0;
    border: 0;
    background: transparent;
    font-size: 16px;
    line-height: 20px;
}
/* The field shell draws the focus ring instead of the app-wide input rule. */
#colibriplus-mobile-app .search-glass-control :deep(.glass-search-field > input:focus-visible) {
    outline: none;
    box-shadow: none;
}
#colibriplus-mobile-app .search-glass-control :deep(.glass-search-field:focus-within) {
    outline: 2px solid var(--ds-focus-ring);
    outline-offset: -2px;
}
@media (max-width: 639px) {
    .night-search-page { max-width: none; min-height: 100dvh; padding-bottom: calc(16px + env(safe-area-inset-bottom)); }
    .search-header { gap: 4px; padding: calc(2px + env(safe-area-inset-top)) 16px 2px; }
    .search-close { flex-basis: 44px; }
    .search-form { gap: 4px; }
    .search-glass-control :deep(.glass-search-field) { min-height: 44px; }
    .search-submit { padding-inline: 10px; font-size: var(--ds-font-caption); }
    .search-filter-bar { gap: 4px; padding: 8px 16px 0; }
    .search-explore-link { padding-inline: 8px; }
    .search-controls { gap: 8px; padding: 8px 16px; scrollbar-width: none; }
    .search-recent { padding: 16px; }
    .search-results-heading { padding: 16px 16px 8px; }
    .search-group { padding-inline: 16px; }
    .search-result-link { gap: 12px; min-height: 96px; padding: 8px; }
    .search-result-image { width: 68px; height: 68px; flex-basis: 68px; }
    .search-skeleton { min-height: 96px; margin-inline: 16px; }
    .search-skeleton > span { width: 68px; height: 68px; flex-basis: 68px; }
}
</style>
