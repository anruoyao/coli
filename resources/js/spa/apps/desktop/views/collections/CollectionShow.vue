<template>
    <SidedContentLayout>
        <template #content>
            <TimelineContainer>
                <PageHeader v-bind:hasBack="true" v-bind:titleText="$t('collection.title')"></PageHeader>

                <div v-if="accessState === 'loading'" class="p-4">
                    <CollectionSkeleton v-bind:count="1"></CollectionSkeleton>
                </div>

                <div v-else-if="accessState === 'guest'" class="p-4">
                    <div class="rounded-2xl border border-bord-pr bg-bg-pr px-6 py-16 text-center">
                        <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-fill-qt text-brand-900">
                            <SvgIcon name="lock-03" classes="size-6"></SvgIcon>
                        </div>
                        <h1 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.guest_title') }}</h1>
                        <p class="mx-auto mt-2 max-w-md text-par-s text-lab-sc">{{ $t('collection.guest_description') }}</p>
                        <button type="button" class="mt-5 rounded-full bg-brand-900 px-5 py-2.5 text-par-s font-semibold text-white" v-on:click="requestAuth">{{ $t('buttons.login') }}</button>
                    </div>
                </div>

                <div v-else-if="accessState === 'private'" class="p-4">
                    <div class="rounded-2xl border border-bord-pr bg-bg-pr px-6 py-16 text-center">
                        <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-fill-qt text-brand-900"><SvgIcon name="lock-03" classes="size-6"></SvgIcon></div>
                        <h1 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.private_title') }}</h1>
                        <p class="mx-auto mt-2 max-w-md text-par-s text-lab-sc">{{ $t('collection.private_description') }}</p>
                    </div>
                </div>

                <div v-else-if="accessState === 'paid'" class="p-4">
                    <div class="rounded-2xl border border-bord-pr bg-bg-pr px-6 py-16 text-center">
                        <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-fill-qt text-brand-900"><SvgIcon name="lock-03" classes="size-6"></SvgIcon></div>
                        <h1 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.paid_title') }}</h1>
                        <p class="mx-auto mt-2 max-w-md text-par-s text-lab-sc">{{ $t('collection.paid_description') }}</p>
                    </div>
                </div>

                <div v-else-if="accessState === 'error'" class="p-4">
                    <div class="rounded-2xl border border-bord-pr bg-bg-pr px-6 py-16 text-center">
                        <h1 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.error_title') }}</h1>
                        <p class="mx-auto mt-2 max-w-md text-par-s text-lab-sc">{{ $t('collection.error_description') }}</p>
                        <button type="button" class="mt-5 rounded-full border border-bord-pr px-5 py-2.5 text-par-s font-semibold text-lab-pr" v-on:click="loadCollection">{{ $t('collection.retry_detail') }}</button>
                    </div>
                </div>

                <div v-else-if="collection" class="space-y-4 p-4">
                    <CollectionHeader
                        v-bind:key="headerVersion"
                        v-bind:collection="collection"
                        v-bind:progress="progress"
                        v-bind:canFollow="canFollow"
                        v-bind:followLoading="state.isFollowing"
                        v-bind:canEdit="isOwner"
                        v-bind:saving="state.isSaving"
                        v-on:follow="toggleFollow"
                        v-on:share="shareCollection"
                        v-on:save="saveCollection"
                    ></CollectionHeader>

                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.posts') }}</h2>
                        <div class="flex rounded-full border border-bord-pr p-1">
                            <button type="button" class="rounded-full p-2" v-bind:class="viewMode === 'grid' ? 'bg-fill-qt text-brand-900' : 'text-lab-sc'" v-on:click="viewMode = 'grid'" aria-label="Grid view"><SvgIcon name="square" classes="size-4"></SvgIcon></button>
                            <button type="button" class="rounded-full p-2" v-bind:class="viewMode === 'list' ? 'bg-fill-qt text-brand-900' : 'text-lab-sc'" v-on:click="viewMode = 'list'" aria-label="List view"><SvgIcon name="layout-right" classes="size-4"></SvgIcon></button>
                        </div>
                    </div>

                    <CollectionPostGrid v-if="viewMode === 'grid' && posts.length" v-bind:posts="posts"></CollectionPostGrid>
                    <CollectionPostList v-else-if="viewMode === 'list' && posts.length" v-bind:posts="posts"></CollectionPostList>
                    <div v-else class="rounded-2xl border border-bord-pr bg-bg-pr px-6 py-16 text-center text-par-s text-lab-sc">
                        {{ $t('collection.posts_empty') }}
                    </div>
                </div>
            </TimelineContainer>
        </template>
        <template v-if="! authStore.isGuest" #sidebar>
            <FollowRecommendationList></FollowRecommendationList>
            <AdGridItem></AdGridItem>
        </template>
    </SidedContentLayout>
</template>

<script>
    import { computed, defineComponent, onMounted, onUnmounted, reactive, ref } from 'vue';
    import { useRoute } from 'vue-router';
    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { useCollectionsStore } from '@D/store/collections/collections.store.js';
    import { useCollectionProgress } from '@/kernel/vue/composables/collections/index.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';

    import SidedContentLayout from '@D/components/layout/SidedContentLayout.vue';
    import TimelineContainer from '@D/components/layout/TimelineContainer.vue';
    import PageHeader from '@D/components/layout/PageHeader.vue';
    import FollowRecommendationList from '@D/components/recommend/follow/list/FollowRecommendationList.vue';
    import AdGridItem from '@D/components/ads/AdGridItem.vue';
    import CollectionHeader from '@/kernel/vue/components/collections/CollectionHeader.vue';
    import CollectionPostGrid from '@/kernel/vue/components/collections/CollectionPostGrid.vue';
    import CollectionPostList from '@/kernel/vue/components/collections/CollectionPostList.vue';
    import CollectionSkeleton from '@/kernel/vue/components/collections/CollectionSkeleton.vue';

    export default defineComponent({
        props: {
            slug: {
                type: String,
                required: true
            }
        },
        setup: function(props) {
            const route = useRoute();
            const authStore = useAuthStore();
            const collectionsStore = useCollectionsStore();
            const { progress, update } = useCollectionProgress();
            const state = reactive({
                isSaving: false,
                isFollowing: false
            });
            const accessState = ref('loading');
            const viewMode = ref('grid');
            const headerVersion = ref(0);
            const collection = computed(() => collectionsStore.collection);
            const posts = computed(() => collection.value?.posts || []);
            const isOwner = computed(() => {
                return Boolean(collection.value?.owner?.id && authStore.userData?.id === collection.value.owner.id);
            });
            const canFollow = computed(() => {
                return ! authStore.isGuest && ! isOwner.value && collection.value?.visibility !== 'private';
            });

            const setAccessError = function(error) {
                const status = error.response?.status;

                if (authStore.isGuest || status === 401) {
                    accessState.value = 'guest';
                } else if (status === 402) {
                    accessState.value = 'paid';
                } else if (status === 403 || status === 404) {
                    accessState.value = 'private';
                } else {
                    accessState.value = 'error';
                }
            };

            const loadCollection = async function() {
                accessState.value = 'loading';
                collectionsStore.reset();

                try {
                    await collectionsStore.fetchCollection(props.slug);
                    accessState.value = 'ready';
                    update();
                } catch (error) {
                    setAccessError(error);
                }
            };

            const toggleFollow = async function() {
                if (state.isFollowing || ! collection.value) {
                    return;
                }

                state.isFollowing = true;

                try {
                    if (collection.value.is_following) {
                        await collectionsStore.unfollowCollection(collection.value.slug);
                    } else {
                        await collectionsStore.followCollection(collection.value.slug);
                    }
                } catch (error) {
                    toastError(error.response?.data?.message || __t('collection.action_failed'));
                } finally {
                    state.isFollowing = false;
                }
            };

            const shareCollection = function() {
                const link = window.location.href;

                navigator.clipboard.writeText(link).then(() => {
                    toastSuccess(__t('toast.share_copied'));
                }).catch(() => {
                    toastError(__t('collection.action_failed'));
                });
            };

            const saveCollection = async function(payload) {
                if (state.isSaving || ! collection.value) {
                    return;
                }

                state.isSaving = true;

                try {
                    await collectionsStore.updateCollection(collection.value.slug, payload);
                    headerVersion.value += 1;
                    toastSuccess(__t('toast.forms.changes_saved'));
                } catch (error) {
                    toastError(error.response?.data?.message || __t('collection.action_failed'));
                } finally {
                    state.isSaving = false;
                }
            };

            const requestAuth = function() {
                colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath });
            };

            const onLoginSucceeded = function() {
                loadCollection();
            };

            onMounted(() => {
                colibriEventBus.on('auth:login-succeeded', onLoginSucceeded);
                loadCollection();
                window.addEventListener('scroll', update, { passive: true });
                window.addEventListener('resize', update, { passive: true });
            });

            onUnmounted(() => {
                colibriEventBus.off('auth:login-succeeded', onLoginSucceeded);
                window.removeEventListener('scroll', update);
                window.removeEventListener('resize', update);
            });

            return {
                authStore: authStore,
                state: state,
                accessState: accessState,
                collection: collection,
                posts: posts,
                progress: progress,
                viewMode: viewMode,
                headerVersion: headerVersion,
                isOwner: isOwner,
                canFollow: canFollow,
                loadCollection: loadCollection,
                toggleFollow: toggleFollow,
                shareCollection: shareCollection,
                saveCollection: saveCollection,
                requestAuth: requestAuth
            };
        },
        components: {
            SidedContentLayout: SidedContentLayout,
            TimelineContainer: TimelineContainer,
            PageHeader: PageHeader,
            FollowRecommendationList: FollowRecommendationList,
            AdGridItem: AdGridItem,
            CollectionHeader: CollectionHeader,
            CollectionPostGrid: CollectionPostGrid,
            CollectionPostList: CollectionPostList,
            CollectionSkeleton: CollectionSkeleton
        }
    });
</script>
