<template>
    <TimelineContainer class="night-page night-page--mobile night-collection">
        <Toolbar v-on:close="$router.back" v-bind:title="title"></Toolbar>
        <div v-if="state.isLoading" class="px-4"><CollectionSkeleton></CollectionSkeleton></div>
        <div v-else-if="state.error" class="mx-4 rounded-2xl border border-bord-pr bg-bg-pr px-5 py-14 text-center">
            <p class="text-par-s text-lab-sc">{{ $t('collection.load_failed') }}</p>
            <button type="button" class="mt-4 rounded-full border border-bord-pr px-5 py-2.5 text-par-s font-semibold text-lab-pr" v-on:click="loadCollections">{{ $t('collection.retry') }}</button>
        </div>
        <div v-else-if="! collections.length" class="mx-4 rounded-2xl border border-bord-pr bg-bg-pr px-5 py-14 text-center text-par-s text-lab-sc">{{ $t('collection.empty') }}</div>
        <div v-else class="grid grid-cols-1 gap-4 px-4">
            <CollectionCard v-for="item in collections" v-bind:key="item.id" v-bind:collection="item"></CollectionCard>
        </div>
        <div v-if="state.isLoadingMore" class="flex justify-center py-5"><div class="colibri-primary-animation"></div></div>
    </TimelineContainer>
</template>

<script>
    import { computed, defineComponent, onMounted, reactive, ref, watch } from 'vue';
    import { useRoute } from 'vue-router';
    import { useCollectionsStore } from '@M/store/collections/collections.store.js';
    import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';

    import TimelineContainer from '@M/components/timeline/feed/TimelineContainer.vue';
    import Toolbar from '@M/components/layout/Toolbar.vue';
    import CollectionCard from '@/kernel/vue/components/collections/CollectionCard.vue';
    import CollectionSkeleton from '@/kernel/vue/components/collections/CollectionSkeleton.vue';

    export default defineComponent({
        props: { username: { type: String, default: '' } },
        setup: function(props) {
            const route = useRoute();
            const store = useCollectionsStore();
            const activeUsername = ref(props.username || route.params.id || route.params.username || '');
            const state = reactive({ isLoading: true, isLoadingMore: false, error: null });
            const collections = computed(() => store.collections);
            const title = computed(() => __t('collection.user_title', { name: activeUsername.value }));
            const loadCollections = async function() {
                if (! activeUsername.value) return;
                state.isLoading = true;
                state.error = null;
                store.reset();
                try { await store.fetchCollections({ username: activeUsername.value }); }
                catch (error) { state.error = error; }
                finally { state.isLoading = false; }
            };
            useInfiniteScroll({ callback: async () => {
                if (state.isLoadingMore || ! store.pagination.has_more) return;
                state.isLoadingMore = true;
                await store.loadMore({ username: activeUsername.value });
                state.isLoadingMore = false;
            }});
            watch(() => props.username, (username) => {
                activeUsername.value = username || route.params.id || route.params.username || '';
                loadCollections();
            });
            onMounted(loadCollections);
            return { state, collections, title, loadCollections };
        },
        components: { TimelineContainer, Toolbar, CollectionCard, CollectionSkeleton }
    });
</script>
