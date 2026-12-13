<script setup>
import { ref } from 'vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { DsButton, DsSkeleton } from '../design/index.js';

const tags = ref([]);
const loading = ref(true);
const error = ref(false);
async function load() {
    loading.value = true;
    error.value = false;
    try {
        const response = await colibriAPI().tags().getFrom('trending');
        tags.value = response.data.data;
    } catch { error.value = true; }
    finally { loading.value = false; }
}
load();
</script>

<template>
    <section class="night-trending-tags" :aria-label="$t('tag.trending')">
        <h2 class="ds-h4">{{ $t('tag.trending') }}</h2>
        <DsSkeleton v-if="loading" variant="rect" height="44px" :label="$t('labels.loading')" />
        <div v-else-if="error" class="night-feedback night-feedback--error" role="alert"><span>{{ $t('tag.error') }}</span> <DsButton size="sm" variant="ghost" @click="load">{{ $t('tag.retry') }}</DsButton></div>
        <div v-else class="night-tag-cloud">
            <RouterLink v-for="tag in tags" :key="tag.id" :to="{ name: 'tag_show', params: { slug: tag.slug } }" class="night-tag-chip" :class="{ 'night-tag-chip--featured': tag.is_featured }" :title="$t('tag.recent', { count: tag.recent_posts_count })">
                <span>#{{ tag.name }}</span><small>{{ tag.posts_count }}</small>
            </RouterLink>
            <span v-if="!tags.length" class="text-par-s text-lab-sc">{{ $t('tag.empty') }}</span>
        </div>
    </section>
</template>
