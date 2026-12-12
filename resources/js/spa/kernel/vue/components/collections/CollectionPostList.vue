<template>
    <div class="divide-y divide-bord-pr overflow-hidden rounded-lg border border-bord-pr">
        <article v-for="post in posts" v-bind:key="post.id" v-bind:data-collection-post-id="post.id" v-bind:class="post.id === activePostId ? 'border-brand-900 bg-fill-qt' : ''" class="flex gap-3 bg-bg-pr p-3 sm:gap-4 sm:p-4">
            <RouterLink v-bind:to="{ name: 'publication_index', params: { hash_id: post.hash_id } }" class="size-24 shrink-0 overflow-hidden rounded-lg bg-fill-qt sm:size-32">
                <ProgressiveImageLoader
                    v-if="firstMedia(post)"
                    v-bind:base64Image="firstMedia(post).lqip_base64"
                    v-bind:src="firstMedia(post).thumbnail_url || firstMedia(post).source_url"
                    loading="lazy"
                    class="block size-full object-cover"
                    alt="Post media"
                ></ProgressiveImageLoader>
                <div v-else class="flex size-full items-center justify-center text-brand-900">
                    <SvgIcon name="file-attachment-01" classes="size-7"></SvgIcon>
                </div>
            </RouterLink>
            <div class="min-w-0 flex-1">
                <p class="text-cap-s font-mono tabular-nums text-brand-900">#{{ post.sequence || post.position + 1 }}</p>
                <RouterLink v-bind:to="{ name: 'publication_index', params: { hash_id: post.hash_id } }" class="line-clamp-2 text-par-m font-semibold text-lab-pr2">
                    {{ postTitle(post) }}
                </RouterLink>
                <p v-if="post.content" class="mt-1 line-clamp-3 whitespace-pre-line break-words text-par-s text-lab-sc">{{ post.content }}</p>
                <div class="mt-2 text-cap-s text-lab-sc"><TimeAgo v-if="post.date?.iso" v-bind:timestamp="post.date.iso"></TimeAgo></div>
            </div>
        </article>
    </div>
</template>

<script>
    import { defineComponent } from 'vue';
    import ProgressiveImageLoader from '@/kernel/vue/components/media/image/ProgressiveImageLoader.vue';

    export default defineComponent({
        props: {
            posts: {
                type: Array,
                default: () => []
            },
            activePostId: {
                type: [Number, String],
                default: null
            }
        },
        setup: function() {
            return {
                firstMedia: function(post) {
                    return post.relations?.media?.[0] || null;
                },
                postTitle: function(post) {
                    return post.title || post.content || __t('collection.untitled_post');
                }
            };
        },
        components: {
            ProgressiveImageLoader: ProgressiveImageLoader
        }
    });
</script>
