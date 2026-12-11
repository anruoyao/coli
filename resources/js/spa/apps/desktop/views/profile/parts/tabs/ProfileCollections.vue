<template>
    <div class="p-4">
        <div v-if="state.isLoading"><CollectionSkeleton></CollectionSkeleton></div>
        <div v-else-if="state.error" class="rounded-2xl border border-bord-pr bg-bg-pr px-6 py-16 text-center">
            <p class="text-par-s text-lab-sc">{{ $t('collection.load_failed') }}</p>
            <button type="button" class="mt-4 rounded-full border border-bord-pr px-5 py-2.5 text-par-s font-semibold text-lab-pr" v-on:click="loadCollections">{{ $t('collection.retry') }}</button>
        </div>
        <div v-else-if="! collections.length" class="rounded-2xl border border-bord-pr bg-bg-pr px-6 py-16 text-center text-par-s text-lab-sc">{{ $t('collection.empty') }}</div>
        <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <CollectionCard v-for="item in collections" v-bind:key="item.id" v-bind:collection="item"></CollectionCard>
        </div>
        <div v-if="state.isLoadingMore" class="flex justify-center py-5"><div class="colibri-primary-animation"></div></div>
    </div>
</template>

<script>
    import { computed, defineComponent, inject, onMounted, reactive, ref, watch } from 'vue';
    import { useCollectionsStore } from '@D/store/collections/collections.store.js';
    import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';

    import CollectionCard from '@/kernel/vue/components/collections/CollectionCard.vue';
    import CollectionSkeleton from '@/kernel/vue/components/collections/CollectionSkeleton.vue';

    export default defineComponent({
        setup: function() {
            const profileData = inject('profileData');
            const store = useCollectionsStore();
            const activeUsername = ref(profileData.value?.username || '');
            const collections = computed(() => store.collections);
            const state = reactive({ isLoading: true, isLoadingMore: false, error: null });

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

            watch(() => profileData.value?.username, (username) => {
                activeUsername.value = username || '';
                loadCollections();
            });
            onMounted(loadCollections);

            return { state, collections, loadCollections };
        },
        components: { CollectionCard, CollectionSkeleton }
    });
</script>
