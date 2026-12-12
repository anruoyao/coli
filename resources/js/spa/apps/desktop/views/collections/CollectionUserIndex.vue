<template>
    <SidedContentLayout>
        <template #content>
            <TimelineContainer class="night-page night-page--desktop night-collection">
                <PageHeader v-bind:hasBack="true" v-bind:titleText="title"></PageHeader>
                <div v-if="state.isLoading" class="px-4"><CollectionSkeleton></CollectionSkeleton></div>
                <div v-else-if="state.error" class="mx-4 rounded-2xl border border-bord-pr bg-bg-pr px-6 py-16 text-center">
                    <p class="text-par-s text-lab-sc">{{ $t('collection.load_failed') }}</p>
                    <button type="button" class="mt-4 rounded-full border border-bord-pr px-5 py-2.5 text-par-s font-semibold text-lab-pr" v-on:click="loadCollections">{{ $t('collection.retry') }}</button>
                </div>
                <div v-else-if="! collections.length" class="mx-4 rounded-2xl border border-bord-pr bg-bg-pr px-6 py-16 text-center text-par-s text-lab-sc">{{ $t('collection.empty') }}</div>
                <div v-else class="grid grid-cols-1 gap-4 px-4 sm:grid-cols-2">
                    <CollectionCard v-for="item in collections" v-bind:key="item.id" v-bind:collection="item"></CollectionCard>
                </div>
                <div v-if="state.isLoadingMore" class="flex justify-center py-5"><div class="colibri-primary-animation"></div></div>
            </TimelineContainer>
        </template>
        <template v-if="! authStore.isGuest" #sidebar>
            <FollowRecommendationList></FollowRecommendationList>
            <AdGridItem></AdGridItem>
        </template>
    </SidedContentLayout>
</template>

<script>
    import { computed, defineComponent, onMounted, reactive, ref, watch } from 'vue';
    import { useRoute } from 'vue-router';
    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { useCollectionsStore } from '@D/store/collections/collections.store.js';
    import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';

    import SidedContentLayout from '@D/components/layout/SidedContentLayout.vue';
    import TimelineContainer from '@D/components/layout/TimelineContainer.vue';
    import PageHeader from '@D/components/layout/PageHeader.vue';
    import FollowRecommendationList from '@D/components/recommend/follow/list/FollowRecommendationList.vue';
    import AdGridItem from '@D/components/ads/AdGridItem.vue';
    import CollectionCard from '@/kernel/vue/components/collections/CollectionCard.vue';
    import CollectionSkeleton from '@/kernel/vue/components/collections/CollectionSkeleton.vue';

    export default defineComponent({
        props: {
            username: {
                type: String,
                default: ''
            }
        },
        setup: function(props) {
            const route = useRoute();
            const authStore = useAuthStore();
            const store = useCollectionsStore();
            const state = reactive({ isLoading: true, isLoadingMore: false, error: null });
            const activeUsername = ref(props.username || route.params.id || route.params.username || '');
            const collections = computed(() => store.collections);
            const title = computed(() => {
                return __t('collection.user_title', { name: activeUsername.value });
            });

            const loadCollections = async function() {
                if (! activeUsername.value) return;
                state.isLoading = true;
                state.error = null;
                store.reset();

                try {
                    await store.fetchCollections({ username: activeUsername.value });
                } catch (error) {
                    state.error = error;
                } finally {
                    state.isLoading = false;
                }
            };

            useInfiniteScroll({
                callback: async () => {
                    if (state.isLoadingMore || ! store.pagination.has_more) return;
                    state.isLoadingMore = true;
                    await store.loadMore({ username: activeUsername.value });
                    state.isLoadingMore = false;
                }
            });

            watch(() => props.username, (username) => {
                activeUsername.value = username || route.params.id || route.params.username || '';
                loadCollections();
            });

            onMounted(loadCollections);

            return { authStore, state, collections, title, loadCollections };
        },
        components: {
            SidedContentLayout,
            TimelineContainer,
            PageHeader,
            FollowRecommendationList,
            AdGridItem,
            CollectionCard,
            CollectionSkeleton
        }
    });
</script>
