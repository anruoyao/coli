<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

const route = useRoute();
const { t } = useI18n();
const router = useRouter();
const input = ref(null);
const filters = reactive({
    query: String(route.query.q || ''),
    type: ['all', 'posts', 'users', 'tags', 'collections'].includes(route.query.type) ? String(route.query.type) : 'all',
    sort: route.query.sort === 'latest' ? 'latest' : 'relevance',
    time: ['day', 'week', 'month', 'year'].includes(route.query.time) ? String(route.query.time) : 'any',
    engagement: ['10', '50', '100'].includes(String(route.query.engagement)) ? String(route.query.engagement) : 'any',
    nsfw: route.query.nsfw === '1'
});
const results = ref([]);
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
    saveRecentSearch();
    suggestions.value = [];
    load(true);
}

function useSearchTerm(query) {
    filters.query = query;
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
    filters.query = '';
    suggestions.value = [];
    nextTick(() => input.value?.focus());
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

function selectType(type) {
    filters.type = type;
}

watch(() => filters.query, query => {
    clearTimeout(suggestTimer);
    const normalized = query.trim();
    if (Array.from(normalized).length < 2) {
        suggestions.value = [];
        return;
    }
    const token = ++suggestGeneration;
    suggestTimer = setTimeout(async () => {
        try {
            const response = await colibriAPI().search().params({ q: normalized }).getFrom('suggest');
            if (token === suggestGeneration && filters.query.trim() === normalized) {
                suggestions.value = response.data.data || [];
            }
        } catch {
            if (token === suggestGeneration) suggestions.value = [];
        }
    }, 220);
});

watch(() => [filters.type, filters.sort, filters.time, filters.engagement, filters.nsfw], () => {
    if (mounted) load(true);
});

watch(() => route.query, query => {
    filters.query = String(query.q || '');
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
    nextTick(() => input.value?.focus());
    load(true);
});

onBeforeUnmount(() => {
    generation++;
    suggestGeneration++;
    clearTimeout(suggestTimer);
});
</script>

<template>
    <main class="night-page night-search-page">
        <header class="search-header">
            <button type="button" class="search-close" :aria-label="$t('pages.search_close')" @click="closeSearch">←</button>
            <form class="search-form" role="search" @submit.prevent="submitSearch">
                <span aria-hidden="true" class="search-symbol"><SvgIcon type="solid" name="search-lg" classes="size-icon-small"></SvgIcon></span>
                <input
                    ref="input"
                    v-model="filters.query"
                    type="search"
                    maxlength="255"
                    autocomplete="off"
                    :placeholder="$t('pages.search_placeholder')"
                    :aria-label="$t('pages.search')"
                    @keydown.esc="closeSearch"
                >
                <button v-if="filters.query" type="button" class="search-clear" @click="clearQuery">×</button>
                <button type="submit" class="search-submit">{{ $t('labels.search') }}</button>
                <div v-if="suggestions.length" class="search-suggestions" role="listbox" :aria-label="$t('pages.search_suggestion')">
                    <button v-for="suggestion in suggestions" :key="`${suggestion.type}-${suggestion.id}`" type="button" role="option" @click="useSearchTerm(suggestion.title)">
                        <span>{{ suggestion.title }}</span><small>{{ typeLabel(suggestion.type) }}</small>
                    </button>
                </div>
            </form>
        </header>

        <nav class="search-tabs" :aria-label="$t('pages.search_all')">
            <button v-for="type in ['all', 'posts', 'users', 'tags', 'collections']" :key="type" type="button" :aria-pressed="filters.type === type" @click="selectType(type)">
                {{ typeLabel(type) }}
            </button>
            <RouterLink to="/explore/posts" class="search-explore-link">{{ $t('labels.explore') }}</RouterLink>
        </nav>

        <section class="search-controls" :aria-label="$t('pages.search_filters')">
            <label>
                <span>{{ $t('pages.search_time') }}</span>
                <select v-model="filters.time">
                    <option value="any">{{ $t('pages.search_any_time') }}</option>
                    <option value="day">{{ $t('pages.search_day') }}</option>
                    <option value="week">{{ $t('pages.search_week') }}</option>
                    <option value="month">{{ $t('pages.search_month') }}</option>
                    <option value="year">{{ $t('pages.search_year') }}</option>
                </select>
            </label>
            <label>
                <span>{{ $t('pages.search_engagement') }}</span>
                <select v-model="filters.engagement">
                    <option value="any">{{ $t('pages.search_any_engagement') }}</option>
                    <option value="10">{{ $t('pages.search_interactions_10') }}</option>
                    <option value="50">{{ $t('pages.search_interactions_50') }}</option>
                    <option value="100">{{ $t('pages.search_interactions_100') }}</option>
                </select>
            </label>
            <label>
                <span>{{ $t('pages.sort') }}</span>
                <select v-model="filters.sort">
                    <option value="relevance">{{ $t('pages.search_relevance') }}</option>
                    <option value="latest">{{ $t('pages.latest') }}</option>
                </select>
            </label>
            <label class="search-nsfw">
                <input v-model="filters.nsfw" type="checkbox">
                <span>{{ $t('pages.search_include_nsfw') }}</span>
            </label>
        </section>

        <p v-if="queryTooShort" class="search-feedback" role="status">{{ $t('pages.search_minimum') }}</p>

        <section v-if="!filters.query.trim() && recentSearches.length" class="search-recent">
            <div><h2>{{ $t('pages.search_recent') }}</h2><button type="button" @click="clearRecentSearches">{{ $t('pages.search_clear_recent') }}</button></div>
            <button v-for="item in recentSearches" :key="item" type="button" @click="useSearchTerm(item)">{{ item }}</button>
        </section>

        <div class="search-results-heading" role="status" aria-live="polite">
            <h1>{{ filters.query.trim() ? $t('pages.results') : $t('pages.search_hot') }}</h1>
            <span v-if="!loading">{{ $t('pages.search_count', { count: resultCount }) }}</span>
        </div>

        <div v-if="loading" class="search-skeletons" role="status" :aria-label="$t('pages.loading')" aria-busy="true">
            <div v-for="item in 6" :key="item" class="search-skeleton"><span></span><div><i></i><i></i></div></div>
        </div>
        <template v-else-if="results.length">
            <section v-for="group in groupedResults" :key="group.type" class="search-group">
                <h2>{{ typeLabel(group.type) }} <span>{{ group.items.length }}</span></h2>
                <article v-for="item in group.items" :key="`${item.type}-${item.id}`" class="search-result">
                    <RouterLink :to="item.url" class="search-result-link">
                        <img v-if="item.cover || item.avatar_url" :src="item.cover || item.avatar_url" :alt="''" class="search-result-image" loading="lazy">
                        <div v-else class="search-result-image search-result-image--empty"><span v-if="item.type === 'tags'">#</span><span v-else-if="item.type === 'collections'">▤</span><SvgIcon v-else type="solid" name="search-lg" classes="size-icon-small"></SvgIcon></div>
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
        <div v-if="hasMore && !loading" class="search-load-more">
            <button type="button" :disabled="loadingMore" @click="load()">{{ loadingMore ? $t('pages.loading') : $t('pages.load_more') }}</button>
        </div>
    </main>
</template>

<style scoped>
.night-search-page { width: 100%; max-width: 1100px; min-height: 100%; margin-inline: auto; padding-bottom: var(--ds-space-12); }
.search-header { position: sticky; top: 0; z-index: 20; display: flex; align-items: center; gap: var(--ds-space-3); padding: var(--ds-space-4) var(--ds-space-6); background: var(--ds-bg-0); border-bottom: 1px solid var(--ds-border); }
.search-close { width: 44px; min-height: 44px; flex: 0 0 44px; border-radius: var(--ds-radius-md); color: var(--ds-text-secondary); font-size: var(--ds-font-h3); cursor: pointer; }
.search-form { position: relative; display: flex; align-items: center; flex: 1; min-width: 0; height: var(--ds-control-lg); padding: 0 var(--ds-space-2) 0 var(--ds-space-3); background: var(--ds-bg-1); border: 1px solid var(--ds-border); border-radius: var(--ds-radius-md); }
.search-symbol { display: flex; align-items: center; color: var(--ds-accent); margin-right: 8px; }
.search-form input { flex: 1; width: 0; height: 100%; color: var(--ds-text-primary); background: transparent; outline: 0; }
.search-form input::placeholder { color: var(--ds-text-muted); }
.search-clear { width: 44px; min-height: 44px; color: var(--ds-text-muted); font-size: var(--ds-font-h3); cursor: pointer; }
.search-submit, .search-load-more button, .search-error button { min-height: 44px; padding: 0 var(--ds-space-3); color: var(--ds-text-primary); background: var(--ds-bg-2); border-radius: var(--ds-radius-md); cursor: pointer; }
.search-suggestions { position: absolute; top: calc(100% + var(--ds-space-2)); left: 0; right: 0; z-index: 30; overflow: hidden; background: var(--ds-bg-1); border: 1px solid var(--ds-border); border-radius: var(--ds-radius-md); box-shadow: var(--ds-shadow-2); }
.search-suggestions button { display: flex; justify-content: space-between; gap: var(--ds-space-4); width: 100%; padding: var(--ds-space-3); text-align: left; color: var(--ds-text-primary); cursor: pointer; }
.search-suggestions button:hover { background: var(--ds-bg-2); }
.search-suggestions small { color: var(--ds-text-muted); }
.search-tabs { display: flex; align-items: stretch; gap: var(--ds-space-1); overflow-x: auto; padding: 0 var(--ds-space-6); border-bottom: 1px solid var(--ds-border); }
.search-tabs button, .search-explore-link { flex: 0 0 auto; min-height: var(--ds-control-lg); padding: 0 var(--ds-space-3); color: var(--ds-text-secondary); border-bottom: 2px solid transparent; white-space: nowrap; cursor: pointer; }
.search-tabs button[aria-pressed="true"] { color: var(--ds-brand); border-color: var(--ds-brand); }
.search-explore-link { display: flex; align-items: center; margin-left: auto; color: var(--ds-accent); }
.search-controls { display: flex; flex-wrap: wrap; align-items: end; gap: var(--ds-space-3); padding: var(--ds-space-5) var(--ds-space-6); border-bottom: 1px solid var(--ds-border); }
.search-controls label:not(.search-nsfw) { display: grid; gap: var(--ds-space-2); color: var(--ds-text-secondary); font-size: var(--ds-font-caption); }
.search-controls select { min-width: 130px; min-height: 44px; padding: 0 var(--ds-space-3); color: var(--ds-text-primary); background: var(--ds-bg-1); border: 1px solid var(--ds-border); border-radius: var(--ds-radius-md); }
.search-nsfw { display: flex; align-items: center; gap: var(--ds-space-2); min-height: 44px; margin-left: auto; color: var(--ds-text-secondary); font-size: var(--ds-font-caption); cursor: pointer; }
.search-nsfw input { accent-color: var(--ds-brand); width: 17px; height: 17px; }
.search-recent { padding: var(--ds-space-5) var(--ds-space-6); border-bottom: 1px solid var(--ds-border); }
.search-recent > div { display: flex; justify-content: space-between; margin-bottom: var(--ds-space-3); }
.search-recent h2, .search-results-heading h1 { font-weight: 600; }
.search-recent > div button { color: var(--ds-accent); font-size: var(--ds-font-caption); }
.search-recent > button { margin: 0 var(--ds-space-2) var(--ds-space-2) 0; padding: var(--ds-space-2) var(--ds-space-3); color: var(--ds-text-secondary); background: var(--ds-bg-1); border: 1px solid var(--ds-border); border-radius: var(--ds-radius-md); }
.search-feedback { padding: var(--ds-space-2) var(--ds-space-6); color: var(--ds-danger); font-size: var(--ds-font-caption); }
.search-results-heading { display: flex; justify-content: space-between; align-items: baseline; padding: var(--ds-space-6) var(--ds-space-6) var(--ds-space-3); }
.search-results-heading span { color: var(--ds-text-muted); font-size: var(--ds-font-caption); }
.search-group { padding: 0 var(--ds-space-6); }
.search-group > h2 { display: flex; align-items: center; gap: var(--ds-space-2); margin: var(--ds-space-4) 0 var(--ds-space-2); font-size: var(--ds-font-body); font-weight: 600; }
.search-group > h2 span { color: var(--ds-text-muted); font-size: var(--ds-font-caption); font-weight: 400; }
.search-result { border-bottom: 1px solid var(--ds-border); }
.search-result-link { display: flex; align-items: center; gap: var(--ds-space-4); min-height: 112px; padding: var(--ds-space-3) var(--ds-space-1); }
.search-result-image { width: 80px; height: 80px; flex: 0 0 80px; object-fit: cover; background: var(--ds-bg-2); border-radius: var(--ds-radius-md); }
.search-result-image--empty { display: grid; place-items: center; color: var(--ds-accent); font-size: var(--ds-font-h3); }
.search-result-copy { min-width: 0; }
.search-result-type { color: var(--ds-text-muted); font-size: var(--ds-font-caption); text-transform: uppercase; letter-spacing: .06em; }
.search-result-copy h3 { overflow: hidden; margin-top: var(--ds-space-1); color: var(--ds-text-primary); font-size: var(--ds-font-body); font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
.search-result-copy p { display: -webkit-box; overflow: hidden; margin-top: var(--ds-space-1); color: var(--ds-text-secondary); font-size: var(--ds-font-caption); line-height: var(--ds-leading-caption); -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
.search-result-copy small { display: inline-block; margin-top: var(--ds-space-1); margin-right: var(--ds-space-2); color: var(--ds-text-muted); font-size: var(--ds-font-caption); }
.search-result-copy mark { color: var(--ds-brand); background: var(--ds-brand-subtle); }
.search-skeleton { display: flex; align-items: center; gap: var(--ds-space-4); min-height: 112px; margin: 0 24px; border-bottom: 1px solid var(--ds-border); }
.search-skeleton > span { width: 80px; height: 80px; flex: 0 0 80px; background: var(--ds-bg-2); border-radius: var(--ds-radius-md); animation: search-pulse 1.2s ease-in-out infinite; }
.search-skeleton > div { display: grid; flex: 1; gap: var(--ds-space-3); }
.search-skeleton i { height: 12px; background: var(--ds-bg-2); border-radius: 4px; animation: search-pulse 1.2s ease-in-out infinite; }
.search-skeleton i:last-child { width: 65%; }
.search-empty { display: grid; justify-items: center; padding: var(--ds-space-16) var(--ds-space-6); color: var(--ds-text-secondary); text-align: center; }
.search-empty > span { margin-bottom: var(--ds-space-3); color: var(--ds-accent); }
.search-empty h2 { color: var(--ds-text-primary); font-weight: 600; }
.search-empty p { margin-top: 8px; font-size: var(--ds-font-caption); }
.search-error { display: flex; justify-content: center; align-items: center; gap: var(--ds-space-4); padding: var(--ds-space-6); color: var(--ds-danger); }
.search-load-more { display: flex; justify-content: center; padding: var(--ds-space-8); }
.search-load-more button:disabled { opacity: .6; cursor: wait; }
@keyframes search-pulse { 50% { opacity: .45; } }
@media (max-width: 639px) {
    .night-search-page { position: fixed; inset: 0; z-index: 60; width: 100%; height: 100dvh; max-width: none; overflow-y: auto; padding-bottom: max(var(--ds-space-6), env(safe-area-inset-bottom)); }
    .search-header { gap: var(--ds-space-2); padding: max(var(--ds-space-2), env(safe-area-inset-top)) var(--ds-space-3) var(--ds-space-2); }
    .search-close { width: 44px; min-height: 44px; flex-basis: 44px; }
    .search-form { height: 44px; padding-inline: var(--ds-space-2) var(--ds-space-1); }
    .search-symbol { margin-right: 4px; }
    .search-submit { padding-inline: var(--ds-space-2); font-size: var(--ds-font-caption); }
    .search-tabs { padding-inline: var(--ds-space-3); }
    .search-tabs button, .search-explore-link { padding-inline: var(--ds-space-3); }
    .search-controls { gap: var(--ds-space-2); padding: var(--ds-space-3); }
    .search-controls label:not(.search-nsfw) { flex: 1 1 30%; }
    .search-controls select { width: 100%; min-width: 0; font-size: var(--ds-font-caption); }
    .search-nsfw { margin-left: 0; font-size: var(--ds-font-caption); }
    .search-recent { padding: var(--ds-space-4); }
    .search-results-heading { padding: var(--ds-space-4) var(--ds-space-4) var(--ds-space-2); }
    .search-group { padding-inline: var(--ds-space-4); }
    .search-result-link { gap: var(--ds-space-3); min-height: 96px; padding-block: var(--ds-space-2); }
    .search-result-image { width: 68px; height: 68px; flex-basis: 68px; }
    .search-result-copy h3 { font-size: var(--ds-font-body); }
    .search-result-copy p { font-size: var(--ds-font-caption); }
    .search-skeleton { min-height: 96px; margin-inline: 16px; }
    .search-skeleton > span { width: 68px; height: 68px; flex-basis: 68px; }
}
</style>
