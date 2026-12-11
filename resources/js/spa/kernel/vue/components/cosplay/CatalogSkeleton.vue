<template>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3" role="status" :aria-label="$t('cosplay.loading')">
        <div v-for="item in 6" :key="item" class="animate-pulse rounded-2xl border border-bord-pr p-3">
            <div class="aspect-square rounded-xl bg-fill-qt"></div>
            <div class="mt-3 h-4 w-3/4 rounded bg-fill-qt"></div>
            <div class="mt-2 h-3 w-1/2 rounded bg-fill-qt"></div>
        </div>
    </div>
</template>
