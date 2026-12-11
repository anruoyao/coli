<template>
    <main class="mx-auto w-full max-w-4xl p-4 text-lab-pr2">
        <RouterLink :to="{ name: 'explore_cosplay' }" class="mb-5 inline-block text-par-s text-brand-900">{{ $t('cosplay.title') }}</RouterLink>
        <CatalogSkeleton v-if="loading" />
        <div v-else-if="error" class="rounded-2xl border border-bord-pr px-5 py-14 text-center" role="alert">
            <p class="text-par-m text-lab-sc">{{ $t(error === 404 ? 'cosplay.missing' : 'cosplay.error') }}</p>
            <button class="mt-4 text-brand-900" @click="load">{{ $t('cosplay.retry') }}</button>
        </div>
        <template v-else-if="entry">
            <header class="overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr">
                <img v-if="kind === 'series' && image" :src="image" :alt="entry.name" class="max-h-80 w-full object-cover bg-fill-qt">
                <div class="p-5">
                    <div class="flex items-start gap-4">
                        <img v-if="kind === 'characters' && image" :src="image" :alt="entry.name" class="size-24 shrink-0 rounded-2xl object-cover bg-fill-qt sm:size-32">
                        <div class="min-w-0 flex-1">
                            <h1 class="break-words text-title-2 font-semibold">{{ entry.name }}</h1>
                            <p v-if="entry.aliases?.length" class="mt-2 break-words text-par-s text-lab-sc">{{ entry.aliases.join(' · ') }}</p>
                            <RouterLink v-if="entry.series" :to="{ name: 'series_show', params: { slug: entry.series.slug } }" class="mt-3 inline-block text-par-m text-brand-900">{{ entry.series.name }}</RouterLink>
                        </div>
                    </div>
                    <p v-if="entry.description" class="mt-5 whitespace-pre-wrap break-words text-par-m leading-relaxed text-lab-sc">{{ entry.description }}</p>
                    <div v-if="kind === 'characters'" class="mt-5 flex flex-wrap items-center gap-4">
                        <button type="button" :disabled="following" :aria-pressed="entry.is_following" class="rounded-full bg-brand-900 px-5 py-2.5 text-par-s text-white disabled:opacity-50" @click="follow">{{ $t(entry.is_following ? 'cosplay.following' : 'cosplay.follow') }}</button>
                        <span class="text-par-s text-lab-sc">{{ $t('cosplay.followers', { count: entry.followers_count || 0 }) }}</span>
                    </div>
                    <p v-if="followError" role="alert" class="mt-3 text-par-s text-red-900">{{ $t('cosplay.error') }}</p>
                </div>
            </header>
            <section class="mt-8">
                <h2 class="mb-4 text-title-3 font-semibold">{{ $t(kind === 'series' ? 'cosplay.characters' : 'cosplay.related') }}</h2>
                <CatalogSkeleton v-if="charactersLoading && !characters.length" />
                <EntryCards v-else-if="characters.length" :entries="characters" />
                <p v-else-if="!charactersError" class="py-6 text-center text-par-s text-lab-sc">{{ $t('cosplay.empty') }}</p>
                <div v-if="charactersError" role="alert" class="my-4 text-center text-par-s text-lab-sc">
                    <p>{{ $t('cosplay.error') }}</p><button class="mt-3 text-brand-900" @click="loadCharacters">{{ $t('cosplay.retry') }}</button>
                </div>
                <button v-else-if="charactersMore" :disabled="charactersLoading" class="mx-auto mt-5 block rounded-full bg-fill-qt px-5 py-2.5 text-par-s text-brand-900" @click="loadCharacters">{{ $t(charactersLoading ? 'cosplay.loading' : 'cosplay.load_more') }}</button>
            </section>
            <section class="mt-8">
                <h2 class="mb-4 text-title-3 font-semibold">{{ $t('cosplay.works') }}</h2>
                <CatalogSkeleton v-if="worksLoading && !works.length" />
                <div v-else-if="works.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <RouterLink v-for="work in works" :key="work.id" :to="{ name: 'publication_index', params: { hash_id: work.post.hash_id } }" class="overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr">
                        <div v-if="work.post.is_sensitive" class="flex aspect-square items-center justify-center bg-fill-qt p-4 text-center text-par-s text-lab-sc">{{ $t('labels.sensitive_content.title') }}</div>
                        <img v-else-if="workImage(work)" :src="workImage(work)" :alt="work.costume_version || entry.name" loading="lazy" class="aspect-square w-full object-cover bg-fill-qt">
                        <div v-else class="flex aspect-square items-center justify-center bg-fill-qt p-4 text-center text-par-s text-lab-sc">{{ work.costume_version || entry.name }}</div>
                        <div class="p-3">
                            <p class="line-clamp-2 text-par-m">{{ work.costume_version || entry.name }}</p>
                            <p class="mt-2 truncate text-par-s text-lab-sc">{{ work.post.relations?.user?.name }}</p>
                        </div>
                    </RouterLink>
                </div>
                <p v-else-if="!worksError" class="rounded-2xl border border-bord-pr p-12 text-center text-par-m text-lab-sc">{{ $t('cosplay.empty_works') }}</p>
                <div v-if="worksError" role="alert" class="my-4 text-center text-par-s text-lab-sc">
                    <p>{{ $t('cosplay.error') }}</p><button class="mt-3 text-brand-900" @click="loadWorks">{{ $t('cosplay.retry') }}</button>
                </div>
                <button v-else-if="worksMore" ref="loadTrigger" :disabled="worksLoading" class="mx-auto mt-6 block rounded-full bg-fill-qt px-6 py-3 text-par-s text-brand-900 disabled:opacity-50" @click="loadWorks">{{ $t(worksLoading ? 'cosplay.loading' : 'cosplay.load_more') }}</button>
            </section>
        </template>
    </main>
</template>

<script setup>
import { computed, ref, watch, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import EntryCards from './EntryCards.vue';
import CatalogSkeleton from './CatalogSkeleton.vue';

const props = defineProps({ slug: { type: String, required: true }, kind: { type: String, required: true } });
const route = useRoute();
const entry = ref(null);
const loading = ref(true);
const error = ref(null);
const following = ref(false);
const followError = ref(false);
const characters = ref([]);
const charactersLoading = ref(false);
const charactersMore = ref(false);
const charactersError = ref(false);
const works = ref([]);
const worksLoading = ref(false);
const worksMore = ref(false);
const worksError = ref(false);
const loadTrigger = ref(null);
let generation = 0;
let characterPage = 0;
let workPage = 0;
let observer;
const originalTitle = document.title;
const image = computed(() => (entry.value?.avatar || entry.value?.cover)?.source_url);

async function load() {
    const token = ++generation;
    loading.value = true;
    error.value = null;
    entry.value = null;
    characters.value = [];
    works.value = [];
    characterPage = 0;
    workPage = 0;
    charactersLoading.value = false;
    worksLoading.value = false;
    charactersMore.value = false;
    worksMore.value = false;
    charactersError.value = false;
    worksError.value = false;
    followError.value = false;
    following.value = false;
    try {
        const response = await colibriAPI().cosplay(props.kind).getFrom(encodeURIComponent(props.slug));
        if (token !== generation) return;
        entry.value = response.data.data;
        document.title = entry.value.seo_title || entry.value.name;
        loadCharacters();
        loadWorks();
    } catch (failure) {
        if (token === generation) error.value = failure.response?.status || 500;
    } finally {
        if (token === generation) loading.value = false;
    }
}
async function loadCharacters() {
    if (charactersLoading.value || !entry.value) return;
    const token = generation;
    charactersLoading.value = true;
    charactersError.value = false;
    try {
        const request = props.kind === 'series'
            ? colibriAPI().cosplay('characters').params({ series_id: entry.value.id, page: characterPage + 1 })
            : colibriAPI().cosplay('characters').params({ page: characterPage + 1, per_page: 8 });
        const response = await request.getFrom(props.kind === 'series' ? '' : `${encodeURIComponent(props.slug)}/related`);
        if (token !== generation) return;
        characters.value.push(...response.data.data);
        characterPage = response.data.meta.current_page;
        charactersMore.value = response.data.meta.has_more;
    } catch {
        if (token === generation) charactersError.value = true;
    } finally {
        if (token === generation) charactersLoading.value = false;
    }
}
async function loadWorks() {
    if (worksLoading.value || !entry.value) return;
    const token = generation;
    worksLoading.value = true;
    worksError.value = false;
    try {
        const response = await colibriAPI().cosplay(props.kind).params({ page: workPage + 1 }).getFrom(`${encodeURIComponent(props.slug)}/works`);
        if (token !== generation) return;
        works.value.push(...response.data.data.filter(work => work.post));
        workPage = response.data.meta.current_page;
        worksMore.value = response.data.meta.has_more;
    } catch {
        if (token === generation) worksError.value = true;
    } finally {
        if (token === generation) worksLoading.value = false;
    }
}
async function follow() {
    if (following.value) return;
    const token = generation;
    following.value = true;
    followError.value = false;
    try {
        const request = colibriAPI().cosplay('characters');
        const path = `${encodeURIComponent(props.slug)}/follow`;
        const response = await (entry.value.is_following ? request.delete(path) : request.sendTo(path));
        if (token === generation) Object.assign(entry.value, response.data.data);
    } catch (failure) {
        if (token !== generation) return;
        if (failure.response?.status === 401) colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath });
        else followError.value = true;
    } finally {
        if (token === generation) following.value = false;
    }
}
function workImage(work) {
    const media = work.post.relations?.media?.find(item => item.type === 'image' || item.thumbnail_url);
    return media?.thumbnail_url || media?.source_url;
}
watch(loadTrigger, element => {
    observer?.disconnect();
    if (!element || !window.IntersectionObserver) return;
    observer = new IntersectionObserver(entries => {
        if (entries.some(item => item.isIntersecting) && worksMore.value && !worksError.value) loadWorks();
    }, { rootMargin: '250px' });
    observer.observe(element);
});
watch(() => [props.slug, props.kind], load, { immediate: true });
onBeforeUnmount(() => {
    generation++;
    observer?.disconnect();
    document.title = originalTitle;
});
</script>
