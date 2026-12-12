<template>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <article v-for="post in posts" v-bind:key="post.id" v-bind:data-collection-post-id="post.id" v-bind:class="post.id === activePostId ? 'border-brand-900 bg-fill-qt' : ''" class="overflow-hidden rounded-lg border border-bord-pr bg-bg-pr">
            <RouterLink v-bind:to="{ name: 'publication_index', params: { hash_id: post.hash_id } }" class="block">
                <div v-if="firstMedia(post)" class="aspect-square overflow-hidden bg-fill-qt">
                    <ProgressiveImageLoader
                        v-bind:base64Image="firstMedia(post).lqip_base64"
                        v-bind:src="firstMedia(post).thumbnail_url || firstMedia(post).source_url"
                        loading="lazy"
                        class="block size-full object-cover"
                        alt="Post media"
                    ></ProgressiveImageLoader>
                </div>
                <div v-else class="flex aspect-square items-center justify-center bg-fill-qt p-3 text-center text-par-s text-lab-sc">
                    {{ postTitle(post) }}
                </div>
            </RouterLink>
            <div class="p-3">
                <p class="text-cap-s font-mono tabular-nums text-brand-900">#{{ post.sequence || post.position + 1 }}</p>
                <RouterLink v-bind:to="{ name: 'publication_index', params: { hash_id: post.hash_id } }" class="line-clamp-2 text-par-s font-medium text-lab-pr2">
                    {{ postTitle(post) }}
                </RouterLink>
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
