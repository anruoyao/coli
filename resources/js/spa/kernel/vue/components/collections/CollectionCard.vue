<template>
    <article class="overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr transition-colors hover:border-brand-900">
        <RouterLink v-bind:to="{ name: 'collection_show', params: { slug: collection.slug } }" class="block">
            <div class="relative aspect-[16/8] overflow-hidden bg-fill-qt">
                <ProgressiveImageLoader
                    v-if="collection.cover"
                    v-bind:base64Image="collection.cover.lqip_base64"
                    v-bind:src="collection.cover.thumbnail_url || collection.cover.source_url"
                    loading="lazy"
                    class="block size-full object-cover"
                    alt="Collection cover"
                ></ProgressiveImageLoader>
                <div v-else class="flex size-full items-center justify-center text-brand-900">
                    <SvgIcon name="folder-code" classes="size-10"></SvgIcon>
                </div>
                <span class="absolute right-3 top-3 rounded-full bg-black/65 px-2.5 py-1 text-cap-s font-medium text-white">
                    {{ visibilityLabel }}
                </span>
            </div>
        </RouterLink>

        <div class="p-4">
            <RouterLink v-bind:to="{ name: 'collection_show', params: { slug: collection.slug } }" class="block">
                <h3 class="truncate text-title-3 font-semibold text-lab-pr2">{{ collection.title }}</h3>
            </RouterLink>
            <div v-if="collection.description" class="mt-1 line-clamp-2 text-par-s text-lab-sc">
                {{ collection.description }}
            </div>

            <div class="mt-4 flex items-center gap-2">
                <RouterLink
                    v-if="collection.owner"
                    v-bind:to="{ name: 'profile_index', params: { id: collection.owner.username } }"
                    class="flex min-w-0 items-center gap-2"
                >
                    <img
                        v-if="collection.owner.avatar_url"
                        v-bind:src="collection.owner.avatar_url"
                        loading="lazy"
                        class="size-6 rounded-full object-cover"
                        alt="Author avatar"
                    >
                    <span class="truncate text-par-s text-lab-sc">{{ collection.owner.name }}</span>
                </RouterLink>
                <span class="ml-auto shrink-0 text-par-s text-lab-sc">
                    {{ collection.posts_count || 0 }} {{ $t('collection.posts') }}
                </span>
            </div>
            <div class="mt-2 flex items-center justify-between text-cap-s text-lab-sc">
                <span>{{ collection.followers_count || 0 }} {{ $t('collection.followers') }}</span>
                <span v-if="collection.is_following" class="text-brand-900">{{ $t('collection.following') }}</span>
            </div>
        </div>
    </article>
</template>

<script>
    import { computed, defineComponent } from 'vue';
    import ProgressiveImageLoader from '@/kernel/vue/components/media/image/ProgressiveImageLoader.vue';

    export default defineComponent({
        props: {
            collection: {
                type: Object,
                required: true
            }
        },
        setup: function(props) {
            return {
                visibilityLabel: computed(() => {
                    return __t(`collection.visibility.${props.collection.visibility}`);
                })
            };
        },
        components: {
            ProgressiveImageLoader: ProgressiveImageLoader
        }
    });
</script>
