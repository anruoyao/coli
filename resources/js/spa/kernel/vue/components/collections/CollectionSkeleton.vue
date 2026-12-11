<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div v-for="item in count" v-bind:key="item" class="overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr">
            <div class="h-32 animate-pulse bg-fill-qt"></div>
            <div class="space-y-3 p-4">
                <div class="h-5 w-2/3 animate-pulse rounded bg-fill-qt"></div>
                <div class="h-3 w-full animate-pulse rounded bg-fill-qt"></div>
                <div class="h-3 w-1/2 animate-pulse rounded bg-fill-qt"></div>
            </div>
        </div>
    </div>
</template>

<script>
    import { defineComponent } from 'vue';

    export default defineComponent({
        props: {
            count: {
                type: Number,
                default: 4
            }
        }
    });
</script>
