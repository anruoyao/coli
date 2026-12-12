<template>
    <SidedContentLayout>
        <template #content>
            <TimelineContainer class="night-page night-page--desktop night-collection">
                <PageHeader v-bind:hasBack="true" v-bind:titleText="$t('collection.title')"></PageHeader>

                <div v-if="accessState === 'loading'" class="p-4"><CollectionSkeleton v-bind:count="1"></CollectionSkeleton></div>
                <div v-else-if="accessState === 'guest'" class="p-4"><div class="rounded-lg border border-bord-pr bg-bg-pr px-6 py-16 text-center"><div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-fill-qt text-brand-900"><SvgIcon name="lock-03" classes="size-6"></SvgIcon></div><h1 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.guest_title') }}</h1><p class="mx-auto mt-2 max-w-md text-par-s text-lab-sc">{{ $t('collection.guest_description') }}</p><button type="button" class="mt-5 min-h-11 rounded-lg bg-brand-900 px-5 text-par-s font-semibold text-white" v-on:click="requestAuth">{{ $t('buttons.login') }}</button></div></div>
                <div v-else-if="accessState === 'private'" class="p-4"><div class="rounded-lg border border-bord-pr bg-bg-pr px-6 py-16 text-center"><div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-fill-qt text-brand-900"><SvgIcon name="lock-03" classes="size-6"></SvgIcon></div><h1 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.private_title') }}</h1><p class="mx-auto mt-2 max-w-md text-par-s text-lab-sc">{{ $t('collection.private_description') }}</p></div></div>
                <div v-else-if="accessState === 'paid'" class="p-4"><div class="rounded-lg border border-bord-pr bg-bg-pr px-6 py-16 text-center"><div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-fill-qt text-brand-900"><SvgIcon name="lock-03" classes="size-6"></SvgIcon></div><h1 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.paid_title') }}</h1><p class="mx-auto mt-2 max-w-md text-par-s text-lab-sc">{{ $t('collection.paid_description') }}</p></div></div>
                <div v-else-if="accessState === 'error'" class="p-4"><div class="rounded-lg border border-bord-pr bg-bg-pr px-6 py-16 text-center"><h1 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.error_title') }}</h1><p class="mx-auto mt-2 max-w-md text-par-s text-lab-sc">{{ $t('collection.error_description') }}</p><button type="button" class="mt-5 min-h-11 rounded-lg border border-bord-pr px-5 text-par-s font-semibold text-lab-pr" v-on:click="loadCollection">{{ $t('collection.retry_detail') }}</button></div></div>

                <div v-else-if="collection" class="space-y-4 p-4">
                    <CollectionHeader v-bind:key="headerVersion" v-bind:collection="collection" v-bind:progress="progress" v-bind:canFollow="canFollow" v-bind:followLoading="state.isFollowing" v-bind:canEdit="isOwner" v-bind:saving="state.isSaving" v-on:follow="toggleFollow" v-on:share="shareCollection" v-on:save="saveCollection"></CollectionHeader>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div><h2 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.posts') }}</h2><p class="mt-1 text-par-s text-lab-sc">{{ $t('collection.reading_progress') }} {{ Math.round(progress) }}%</p></div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button v-if="posts.length" type="button" class="min-h-11 rounded-lg bg-brand-900 px-4 text-par-s font-semibold text-white" v-on:click="startReading">{{ hasReadingPosition ? $t('collection.continue_reading') : $t('collection.start_reading') }}</button>
                            <div class="flex rounded-lg border border-bord-pr p-1"><button type="button" class="min-h-9 min-w-9 rounded-md p-2" v-bind:class="viewMode === 'grid' ? 'bg-fill-qt text-brand-900' : 'text-lab-sc'" v-on:click="viewMode = 'grid'" aria-label="Grid view"><SvgIcon name="square" classes="size-4"></SvgIcon></button><button type="button" class="min-h-9 min-w-9 rounded-md p-2" v-bind:class="viewMode === 'list' ? 'bg-fill-qt text-brand-900' : 'text-lab-sc'" v-on:click="viewMode = 'list'" aria-label="List view"><SvgIcon name="layout-right" classes="size-4"></SvgIcon></button></div>
                        </div>
                    </div>

                    <CollectionReader v-if="readerPost" v-bind:post="readerPost" v-bind:number="readerNumber" v-bind:total="collection.posts_count || posts.length" v-bind:has-previous="hasPrevious" v-bind:has-next="hasNext" v-bind:loading="state.isReading" v-on:previous="readPrevious" v-on:next="readNext" v-on:close="closeReader"></CollectionReader>
                    <CollectionPostGrid v-if="viewMode === 'grid' && posts.length" v-bind:posts="posts" v-bind:active-post-id="readerPost?.id"></CollectionPostGrid>
                    <CollectionPostList v-else-if="viewMode === 'list' && posts.length" v-bind:posts="posts" v-bind:active-post-id="readerPost?.id"></CollectionPostList>
                    <div v-else class="rounded-lg border border-bord-pr bg-bg-pr px-6 py-16 text-center text-par-s text-lab-sc">{{ $t('collection.posts_empty') }}</div>
                    <button v-if="pagination.has_more" type="button" class="min-h-11 w-full rounded-lg border border-bord-pr text-par-s font-semibold text-lab-pr" v-bind:disabled="state.isLoadingMore" v-on:click="loadMore">{{ state.isLoadingMore ? $t('collection.loading') : $t('collection.load_more') }}</button>
                </div>
            </TimelineContainer>
        </template>
        <template v-if="! authStore.isGuest" #sidebar><FollowRecommendationList></FollowRecommendationList><AdGridItem></AdGridItem></template>
    </SidedContentLayout>
</template>

<script>
    import { computed, defineComponent, nextTick, onMounted, onUnmounted, reactive, ref } from 'vue';
    import { useRoute, useRouter } from 'vue-router';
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
    import CollectionReader from '@/kernel/vue/components/collections/CollectionReader.vue';

    export default defineComponent({
        props: { slug: { type: String, required: true } },
        setup: function(props) {
            const route = useRoute();
            const router = useRouter();
            const authStore = useAuthStore();
            const collectionsStore = useCollectionsStore();
            const { progress, update } = useCollectionProgress();
            const state = reactive({ isSaving: false, isFollowing: false, isReading: false, isLoadingMore: false });
            const accessState = ref('loading');
            const viewMode = ref('grid');
            const headerVersion = ref(0);
            const readerPost = ref(null);
            const collection = computed(() => collectionsStore.collection);
            const posts = computed(() => collection.value?.posts || []);
            const pagination = computed(() => collectionsStore.pagination);
            const readerIndex = computed(() => posts.value.findIndex((post) => post.id === readerPost.value?.id));
            const readerNumber = computed(() => readerIndex.value + 1);
            const hasPrevious = computed(() => readerIndex.value > 0);
            const hasNext = computed(() => readerIndex.value !== -1 && readerIndex.value < posts.value.length - 1);
            const readingStorageKey = computed(() => `mariawk:collection:position:${props.slug}`);
            const hasReadingPosition = computed(() => { try { return localStorage.getItem(readingStorageKey.value) !== null; } catch (error) { return false; } });
            const isOwner = computed(() => Boolean(collection.value?.owner?.id && authStore.userData?.id === collection.value.owner.id));
            const canFollow = computed(() => ! authStore.isGuest && ! isOwner.value && collection.value?.visibility !== 'private');

            const setAccessError = (error) => { const status = error.response?.status; if (authStore.isGuest || status === 401) accessState.value = 'guest'; else if (status === 402) accessState.value = 'paid'; else if (status === 403 || status === 404) accessState.value = 'private'; else accessState.value = 'error'; };
            const scrollToReaderPost = () => { if (readerPost.value) document.querySelector(`[data-collection-post-id="${readerPost.value.id}"]`)?.scrollIntoView({ block: 'center', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' }); };
            const setReaderPost = async function(index) {
                if (index < 0 || index >= posts.value.length) return;
                readerPost.value = posts.value[index];
                state.isReading = true;
                try { localStorage.setItem(readingStorageKey.value, String(readerPost.value.position)); } catch (error) {}
                await router.replace({ query: { ...route.query, post: readerPost.value.hash_id } });
                await nextTick();
                scrollToReaderPost();
                state.isReading = false;
            };
            const restoreReader = async function() {
                let index = route.query.post ? posts.value.findIndex((post) => post.hash_id === route.query.post) : -1;
                if (index === -1) { try { const position = Number(localStorage.getItem(readingStorageKey.value)); index = posts.value.findIndex((post) => Number(post.position) === position); } catch (error) {} }
                if (index !== -1) await setReaderPost(index);
            };
            const startReading = function() { let position = -1; try { position = Number(localStorage.getItem(readingStorageKey.value)); } catch (error) {} const index = posts.value.findIndex((post) => Number(post.position) === position); setReaderPost(index === -1 ? 0 : index); };
            const readPrevious = () => setReaderPost(readerIndex.value - 1);
            const readNext = () => setReaderPost(readerIndex.value + 1);
            const closeReader = () => { readerPost.value = null; router.replace({ query: { ...route.query, post: undefined } }); };
            const onKeydown = (event) => { if (! readerPost.value || ['INPUT', 'TEXTAREA', 'SELECT'].includes(event.target.tagName)) return; if (event.key === 'ArrowLeft') { event.preventDefault(); readPrevious(); } if (event.key === 'ArrowRight') { event.preventDefault(); readNext(); } };

            const loadCollection = async function() { accessState.value = 'loading'; collectionsStore.reset(); try { await collectionsStore.fetchCollection(props.slug, { per_page: 100 }); accessState.value = 'ready'; update(); await restoreReader(); } catch (error) { setAccessError(error); } };
            const loadMore = async function() { if (state.isLoadingMore) return; state.isLoadingMore = true; try { await collectionsStore.loadMoreCollection(props.slug); } catch (error) { toastError(error.response?.data?.message || __t('collection.action_failed')); } finally { state.isLoadingMore = false; } };
            const toggleFollow = async function() { if (state.isFollowing || ! collection.value) return; state.isFollowing = true; try { if (collection.value.is_following) await collectionsStore.unfollowCollection(collection.value.slug); else await collectionsStore.followCollection(collection.value.slug); } catch (error) { toastError(error.response?.data?.message || __t('collection.action_failed')); } finally { state.isFollowing = false; } };
            const shareCollection = () => navigator.clipboard.writeText(window.location.href).then(() => toastSuccess(__t('toast.share_copied'))).catch(() => toastError(__t('collection.action_failed')));
            const saveCollection = async function(payload) { if (state.isSaving || ! collection.value) return; state.isSaving = true; try { await collectionsStore.updateCollection(collection.value.slug, payload); headerVersion.value += 1; toastSuccess(__t('toast.forms.changes_saved')); } catch (error) { toastError(error.response?.data?.message || __t('collection.action_failed')); } finally { state.isSaving = false; } };
            const requestAuth = () => colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath });
            const onLoginSucceeded = () => loadCollection();

            onMounted(() => { colibriEventBus.on('auth:login-succeeded', onLoginSucceeded); loadCollection(); window.addEventListener('scroll', update, { passive: true }); window.addEventListener('resize', update, { passive: true }); window.addEventListener('keydown', onKeydown); });
            onUnmounted(() => { colibriEventBus.off('auth:login-succeeded', onLoginSucceeded); window.removeEventListener('scroll', update); window.removeEventListener('resize', update); window.removeEventListener('keydown', onKeydown); });

            return { authStore, state, accessState, collection, posts, pagination, progress, viewMode, headerVersion, isOwner, canFollow, readerPost, readerNumber, hasPrevious, hasNext, hasReadingPosition, loadCollection, loadMore, toggleFollow, shareCollection, saveCollection, requestAuth, startReading, readPrevious, readNext, closeReader };
        },
        components: { SidedContentLayout, TimelineContainer, PageHeader, FollowRecommendationList, AdGridItem, CollectionHeader, CollectionPostGrid, CollectionPostList, CollectionSkeleton, CollectionReader }
    });
</script>
