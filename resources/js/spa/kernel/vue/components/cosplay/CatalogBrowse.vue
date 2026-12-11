<template>
    <section class="mx-auto w-full max-w-4xl p-4 text-lab-pr2">
        <h1 class="mb-5 text-title-2 font-semibold">{{ $t('cosplay.title') }}</h1>
        <div class="mb-5 flex gap-2" role="group" :aria-label="$t('cosplay.title')">
            <button v-for="type in ['characters', 'series']" :key="type" type="button" :aria-pressed="kind === type" :class="kind === type ? 'bg-brand-900 text-white' : 'bg-fill-qt text-lab-pr2'" class="rounded-full px-5 py-2.5 text-par-s" @click="kind = type">{{ $t(`cosplay.${type}`) }}</button>
        </div>
        <form class="mb-5 flex gap-2" @submit.prevent="load(true)">
            <input v-model="search" type="search" maxlength="255" :aria-label="$t('cosplay.search')" :placeholder="$t('cosplay.search')" class="min-w-0 flex-1 rounded-xl border border-bord-pr bg-input-pr px-4 py-3 text-par-m text-lab-pr outline-hidden focus:border-brand-900">
            <button class="rounded-xl bg-fill-qt px-4 text-par-s text-brand-900" type="submit">{{ $t('labels.search') }}</button>
        </form>
        <CatalogSkeleton v-if="loading && !entries.length" />
        <EntryCards v-else-if="entries.length" :entries="entries" :kind="kind" />
        <p v-else-if="!error" class="rounded-2xl border border-bord-pr p-12 text-center text-par-m text-lab-sc">{{ $t('cosplay.empty') }}</p>
        <div v-if="error" role="alert" class="mt-5 rounded-xl border border-bord-pr p-5 text-center text-par-s text-lab-sc">
            <p>{{ $t('cosplay.error') }}</p><button class="mt-3 text-brand-900" @click="load(!entries.length)">{{ $t('cosplay.retry') }}</button>
        </div>
        <button v-else-if="hasMore" type="button" :disabled="loading" class="mx-auto mt-6 block rounded-full bg-fill-qt px-6 py-3 text-par-s text-brand-900 disabled:opacity-50" @click="load(false)">{{ $t(loading ? 'cosplay.loading' : 'cosplay.load_more') }}</button>
    </section>
</template>

<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import EntryCards from './EntryCards.vue';
import CatalogSkeleton from './CatalogSkeleton.vue';

const kind = ref('characters');
const search = ref('');
const entries = ref([]);
const loading = ref(false);
const error = ref(false);
const hasMore = ref(false);
let page = 0;
let query = '';
let generation = 0;

async function load(reset = false) {
    if (loading.value && !reset) return;
    const token = reset ? ++generation : generation;
    if (reset) {
        entries.value = [];
        page = 0;
        hasMore.value = false;
        query = search.value.trim();
    }
    loading.value = true;
    error.value = false;
    try {
        const response = await colibriAPI().cosplay(kind.value).params({ q: query, page: page + 1 }).getFrom('');
        if (token !== generation) return;
        entries.value.push(...response.data.data);
        page = response.data.meta.current_page;
        hasMore.value = response.data.meta.has_more;
    } catch {
        if (token === generation) error.value = true;
    } finally {
        if (token === generation) loading.value = false;
    }
}
watch(kind, () => load(true), { immediate: true });
onBeforeUnmount(() => generation++);
</script>
