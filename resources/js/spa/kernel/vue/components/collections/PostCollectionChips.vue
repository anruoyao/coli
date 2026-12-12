<template>
    <div v-if="collections.length" class="flex min-w-0 items-center gap-2 overflow-x-auto px-4 pb-1" v-bind:aria-label="$t('collection.included_in')">
        <span class="shrink-0 text-cap-s text-lab-sc">{{ $t('collection.included_in') }}</span>
        <div class="flex shrink-0 gap-2">
            <RouterLink
                v-for="collection in collections"
                v-bind:key="collection.id"
                v-bind:to="{ name: 'collection_show', params: { slug: collection.slug } }"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-bord-pr bg-bg-pr px-3 text-par-s font-medium text-lab-pr2 hover:border-brand-900 hover:text-brand-900"
            >
                <SvgIcon name="folder-code" classes="size-4 shrink-0"></SvgIcon>
                <span class="max-w-48 truncate">{{ collection.title }}</span>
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
