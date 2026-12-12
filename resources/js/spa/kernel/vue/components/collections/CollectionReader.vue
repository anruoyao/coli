<template>
    <section v-if="post" class="night-collection-reader overflow-hidden rounded-lg border border-bord-pr bg-bg-pr" aria-labelledby="collection-reader-title">
        <div class="border-b border-bord-pr p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-mono text-cap-s uppercase tracking-[0.12em] text-brand-900">{{ $t('collection.reading') }}</p>
                    <h2 id="collection-reader-title" class="mt-1 truncate text-title-3 font-semibold text-lab-pr2">{{ postTitle }}</h2>
                </div>
                <button type="button" class="min-h-11 min-w-11 shrink-0 rounded-lg border border-bord-pr text-lab-sc hover:text-lab-pr" v-bind:aria-label="$t('collection.close_reader')" v-on:click="$emit('close')">
                    <SvgIcon name="x" classes="mx-auto size-5"></SvgIcon>
                </button>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-2 text-par-s text-lab-sc">
                <span class="tabular-nums">{{ $t('collection.position', { current: number, total: total }) }}</span>
                <span aria-hidden="true">·</span>
                <span class="h-1.5 min-w-32 flex-1 overflow-hidden rounded-full bg-fill-qt"><span class="block h-full bg-brand-900 transition-[width] duration-150" v-bind:style="{ width: `${progress}%` }"></span></span>
            </div>
        </div>

        <article class="p-4 sm:p-6">
            <div v-if="firstMedia" class="mb-5 overflow-hidden rounded-lg border border-bord-pr bg-fill-qt">
                <ProgressiveImageLoader
                    v-bind:base64Image="firstMedia.lqip_base64"
                    v-bind:src="firstMedia.source_url || firstMedia.thumbnail_url"
                    width="16"
                    height="9"
                    class="block w-full"
                    v-bind:alt="postTitle"
                ></ProgressiveImageLoader>
            </div>
            <p v-if="post.content" class="whitespace-pre-line break-words text-par-l leading-8 text-lab-pr">{{ post.content }}</p>
            <RouterLink v-bind:to="{ name: 'publication_index', params: { hash_id: post.hash_id } }" class="mt-5 inline-flex min-h-11 items-center rounded-lg border border-bord-pr px-4 text-par-s font-semibold text-lab-pr2 hover:border-brand-900 hover:text-brand-900">
                {{ $t('collection.open_post') }}
            </RouterLink>
        </article>

        <div class="flex items-center justify-between gap-2 border-t border-bord-pr p-4 sm:p-5">
            <button type="button" class="min-h-11 rounded-lg border border-bord-pr px-4 text-par-s font-semibold text-lab-pr disabled:cursor-not-allowed disabled:opacity-40" v-bind:disabled="! hasPrevious || loading" v-on:click="$emit('previous')">
                {{ $t('collection.previous') }}
            </button>
            <button type="button" class="min-h-11 rounded-lg bg-brand-900 px-4 text-par-s font-semibold text-white disabled:cursor-not-allowed disabled:opacity-40" v-bind:disabled="! hasNext || loading" v-on:click="$emit('next')">
                {{ loading ? $t('collection.loading') : $t('collection.next') }}
            </button>
        </div>
    </section>
</template>

<script>
    import { computed, defineComponent } from 'vue';
    import ProgressiveImageLoader from '@/kernel/vue/components/media/image/ProgressiveImageLoader.vue';

    export default defineComponent({
        emits: ['previous', 'next', 'close'],
        components: { ProgressiveImageLoader },
        props: {
            post: { type: Object, default: null },
            number: { type: Number, default: 1 },
            total: { type: Number, default: 0 },
            hasPrevious: Boolean,
            hasNext: Boolean,
            loading: Boolean
        },
        setup: function(props) {
            return {
                firstMedia: computed(() => props.post?.relations?.media?.[0] || null),
                postTitle: computed(() => props.post?.title || props.post?.content || __t('collection.untitled_post')),
                progress: computed(() => props.total ? (props.number / props.total) * 100 : 0)
            };
        }
    });
</script>
