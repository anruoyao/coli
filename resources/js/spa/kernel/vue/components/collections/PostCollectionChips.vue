<template>
    <div v-if="collections.length" class="flex min-w-0 items-center gap-2 overflow-x-auto px-4 pb-1" v-bind:aria-label="$t('collection.included_in')">
        <span class="shrink-0 text-cap-s text-lab-sc">{{ $t('collection.included_in') }}</span>
        <div class="flex shrink-0 gap-2">
            <RouterLink
                v-for="collection in collections"
                v-bind:key="collection.id"
                v-bind:to="{ name: 'collection_show', params: { slug: collection.slug } }"
                class="ios-collection-chip"
            >
                <SvgIcon name="folder-code" type="line" classes="size-4 shrink-0"></SvgIcon>
                <span class="post-label ios-badge ios-badge--accent truncate">{{ collection.title }}</span>
            </RouterLink>
        </div>
    </div>
</template>

<script>
    import { computed, defineComponent } from 'vue';

    export default defineComponent({
        props: {
            collections: {
                type: Array,
                default: () => []
            }
        },
        setup: function(props) {
            return { collections: computed(() => props.collections || []) };
        }
    });
</script>
