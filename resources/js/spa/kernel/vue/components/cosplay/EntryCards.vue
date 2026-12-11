<template>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <RouterLink v-for="entry in entries" :key="entry.id" :to="{ name: kind === 'characters' ? 'character_show' : 'series_show', params: { slug: entry.slug } }" class="overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr">
            <img v-if="image(entry)" :src="image(entry)" :alt="entry.name" loading="lazy" class="aspect-square w-full object-cover bg-fill-qt">
            <div v-else class="flex aspect-square items-center justify-center bg-fill-qt p-4 text-center text-title-2 text-lab-sc" aria-hidden="true">{{ entry.name.slice(0, 1) }}</div>
            <div class="p-3">
                <h3 class="text-par-m font-semibold text-lab-pr2 break-words">{{ entry.name }}</h3>
                <p v-if="entry.series" class="mt-1 text-par-s text-lab-sc">{{ entry.series.name }}</p>
                <p v-if="entry.aliases?.length" class="mt-1 line-clamp-2 text-par-s text-lab-sc">{{ entry.aliases.join(' · ') }}</p>
            </div>
        </RouterLink>
    </div>
</template>

<script setup>
defineProps({ entries: { type: Array, default: () => [] }, kind: { type: String, default: 'characters' } });
function image(entry) {
    const media = entry.avatar || entry.cover;
    return media?.thumbnail_url || media?.source_url;
}
</script>
