<template>
    <SidedContentLayout><template #content><TimelineContainer class="night-page night-page--desktop night-home">
        <HomeSpotlight :posts="authStore.isGuest ? guestPosts : [...globalPinnedPosts, ...recommendedPosts, ...timelinePosts]" :loading="authStore.isGuest ? guestState.isLoading : state.isLoading" />
        <template v-if="!authStore.isGuest">
            <HomeHeader />
            <div class="night-feed-tabs" :aria-label="$t('pages.feed')">
                <button type="button" :aria-pressed="state.activeTab === 0" @click="switchTab(0)">{{ $t('labels.following') }}</button>
                <button type="button" :aria-pressed="state.activeTab === 1" @click="switchTab(1)">{{ $t('labels.for_you') }}</button>
            </div>
            <div v-if="state.activeTab === 1" class="night-tag-source" :aria-label="$t('tag.followed_source')">
                <button v-for="source in ['', 'tags']" :key="source" type="button" class="night-tag-chip" :aria-pressed="recommendationSource === source" :disabled="state.isLoading || state.isRecommendLoading || state.isLoadingContent || state.isUpdating" @click="switchSource(source)">{{ $t(source ? 'tag.followed_source' : 'tag.all_source') }}</button>
            </div>
            <div class="px-4 py-4"><StoriesFeed /></div>
            <PublicationEditorTrigger />
            <template v-if="state.isLoading || state.isRecommendLoading"><TimelinePublicationSkeleton v-for="item in 3" :key="item" /></template>
            <template v-else>
                <TimelinePublication v-for="post in globalPinnedPosts" :key="'pin_' + post.hash_id" :postData="post" :isPinned="true" @delete="handlePostDelete(post)" />
                <FeedUpdate v-if="activeUpdates.length" :posts="activeUpdates" @click="state.activeTab === 0 ? applyTimelineUpdate() : applyRecommendedUpdate()" />
                <TimelinePublication v-for="post in activePosts" :key="post.hash_id" :postData="post" @delete="handlePostDelete(post)" />
                <DsEmptyState v-if="!activePosts.length && !feedError" :title="$t('pages.empty_feed')" :description="$t('pages.empty_feed_caption')">
                    <RouterLink :to="{ name: 'explore_cosplay' }" class="ds-button ds-button--secondary">{{ $t('cosplay.characters') }}</RouterLink>
                </DsEmptyState>
            </template>
        </template>
        <template v-else>
            <TimelinePublicationSkeleton v-if="guestState.isLoading" />
            <TimelinePublication v-for="post in guestPosts" v-else :key="post.hash_id" :postData="post" />
            <DsEmptyState v-if="!guestState.isLoading && !guestPosts.length && !feedError" :title="$t('pages.empty_feed')" :description="$t('pages.empty_feed_caption')" />
        </template>
        <div v-if="feedError" class="night-feedback night-feedback--error" role="alert"><p>{{ $t('cosplay.error') }}</p><DsButton variant="secondary" @click="retryFeed">{{ $t('cosplay.retry') }}</DsButton></div>
        <div v-else-if="displayedPosts.length && hasMore" class="night-load-more">
            <DsButton variant="secondary" :loading="state.isLoadingContent || guestState.isLoadingContent" @click="loadMorePosts">{{ $t('cosplay.load_more') }}</DsButton>
        </div>
    </TimelineContainer></template><template v-if="!authStore.isGuest" #sidebar><FollowRecommendationList /><AdGridItem /></template></SidedContentLayout><ScrollTopButton />
</template>

<script>
    import HomeSpotlight from '@/kernel/vue/components/pages/HomeSpotlight.vue';
    import { DsButton, DsEmptyState } from '@/kernel/vue/components/design/index.js';
    import { defineComponent, ref, reactive, onMounted, onUnmounted, computed } from 'vue';
    import { useTimelineStore } from '@D/store/timeline/timeline.store.js';
    import { useGuestFeedStore } from '@D/store/timeline/guest-feed.store.js';
    import { useExplorePostsStore } from '@D/store/explore/posts.store.js';
    import { usePinsStore } from '@D/store/timeline/pins.store.js';
    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { useDeletePost } from '@/kernel/vue/composables/delete-post/index.js';
    import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';

    import StoriesFeed from '@D/components/stories/feed/StoriesFeed.vue';
    import TimelinePublication from '@D/components/timeline/feed/TimelinePublication.vue';
    import TimelinePublicationSkeleton from '@D/components/timeline/feed/TimelinePublicationSkeleton.vue';
    import PublicationEditorTrigger from '@D/features/home/parts/PublicationEditorTrigger.vue';

    import TimelineContainer from '@D/components/layout/TimelineContainer.vue';
    import ScrollTopButton from '@D/components/inter-ui/buttons/ScrollTopButton.vue';
    import FollowRecommendationList from '@D/components/recommend/follow/list/FollowRecommendationList.vue';
    import AdGridItem from '@D/components/ads/AdGridItem.vue';
    import SidedContentLayout from '@D/components/layout/SidedContentLayout.vue';
    import HomeHeader from '@D/views/home/parts/HomeHeader.vue';
    import FeedUpdate from '@D/components/timeline/update/FeedUpdate.vue';

    export default defineComponent({
        setup: function() {
            const state = reactive({
                isLoading: true,
                isLoadingContent: false,
                noMoreContent: false,
                isUpdating: false,
                activeTab: 0,
                isRecommendLoading: false,
                error: false,
                noMoreRecommend: false,
                filter: {
                    page: 1
                }
            });

            // 访客加载状态
            const guestState = reactive({
                isLoading: true,
                isLoadingContent: false,
                noMore: false,
            });

            let updateIntervalId = null;
            let updateAttempts = 0;
            const { postDeleter } = useDeletePost();
            const timelineStore = useTimelineStore();
            const explorePostsStore = useExplorePostsStore();
            const guestFeedStore = useGuestFeedStore();
            const pinsStore = usePinsStore();
            const authStore = useAuthStore();

            const timelineNewPosts = computed(() => {
                return timelineStore.update;
            });

            const timelinePosts = computed(() => {
                return timelineStore.posts;
            });

            const recommendedNewPosts = computed(() => {
                return explorePostsStore.update;
            });

            const recommendationSource = computed(() => explorePostsStore.filter.source || '');

            const recommendedPosts = computed(() => {
                return explorePostsStore.posts;
            });

            const globalPinnedPosts = computed(() => {
                return pinsStore.posts;
            });

            const guestPosts = computed(() => {
                return guestFeedStore.posts;
            });
            const activePosts = computed(() => state.activeTab === 0 ? timelinePosts.value : recommendedPosts.value);
            const activeUpdates = computed(() => state.activeTab === 0 ? timelineNewPosts.value : recommendedNewPosts.value);
            const displayedPosts = computed(() => authStore.isGuest ? guestPosts.value : activePosts.value);
            const hasMore = computed(() => authStore.isGuest ? !guestState.noMore : state.activeTab === 0 ? !state.noMoreContent : !state.noMoreRecommend);


            onMounted(async () => {
                // 访客：只加载公开精选流
                if (authStore.isGuest) {
                    state.isLoading = false;
                    guestState.isLoading = true;

                    await guestFeedStore.initialLoad();

                    guestState.isLoading = false;

                    return;
                }

                state.isLoading = true;

                await Promise.allSettled([
                    timelineStore.initialLoad(),
                    recommendedPosts.value.length ? Promise.resolve() : explorePostsStore.fetchPosts()
                ]);

                pinsStore.fetchGlobalPins();

                state.isLoading = false;

                updateIntervalId = setInterval(async () => {
                    if(! state.isUpdating) {
                        const activeNewPosts = (state.activeTab === 0) ? timelineNewPosts.value : recommendedNewPosts.value;

                        if(activeNewPosts.length == 0 && updateAttempts > 10) {
                            clearInterval(updateIntervalId);
                        }
                        else {
                            state.isUpdating = true;

                            if(state.activeTab === 0) {
                                if(timelinePosts.value.length) {
                                    await timelineStore.updateFeed();
                                }
                            }
                            else {
                                if(recommendedPosts.value.length) {
                                    await explorePostsStore.updateFeed();
                                }
                            }

                            state.isUpdating = false;

                            updateAttempts++;
                        }
                    }
                }, ((60 * 1000) * 10));
            });

            // 访客登录成功后：初始化登录态首页数据（无刷新）
            const onLoginSucceeded = async function() {
                if (! timelinePosts.value.length) {
                    state.isLoading = true;

                    await timelineStore.initialLoad();

                    pinsStore.fetchGlobalPins();

                    state.isLoading = false;
                }
            };

            colibriEventBus.on('auth:login-succeeded', onLoginSucceeded);

            onUnmounted(() => {
                if(updateIntervalId) {
                    clearInterval(updateIntervalId);
                }

                colibriEventBus.off('auth:login-succeeded', onLoginSucceeded);
			});

            const retryFeed = async () => {
                state.error = false;
                const activePosts = authStore.isGuest ? guestPosts.value : state.activeTab === 0 ? timelinePosts.value : recommendedPosts.value;
                if (activePosts.length) {
                    guestState.noMore = false;
                    state.noMoreContent = false;
                    state.noMoreRecommend = false;
                    guestFeedStore.error = false;
                    explorePostsStore.error = false;
                    await loadMorePosts();
                    return;
                }
                state.isLoading = true;
                try {
                    if (authStore.isGuest) {
                        guestState.noMore = false;
                        await guestFeedStore.initialLoad();
                    } else if (state.activeTab === 0) {
                        state.noMoreContent = false;
                        await timelineStore.initialLoad();
                    } else await loadRecommended();
                } catch {
                    state.error = true;
                } finally {
                    state.isLoading = false;
                }
            };

            const loadRecommended = async () => {
                state.isRecommendLoading = true;

                state.error = false;
                explorePostsStore.resetFilter();

                const hasPosts = recommendedPosts.value.length;

                if(! hasPosts) {
                    try { await explorePostsStore.fetchPosts(); }
                    catch { state.error = true; }
                }

                state.isRecommendLoading = false;
            };

            const switchSource = async source => {
                if (recommendationSource.value === source) return;
                explorePostsStore.setSource(source);
                state.noMoreRecommend = false;
                await loadRecommended();
            };

            const switchTab = (tabIndex) => {
                if(state.activeTab === tabIndex) {
                    return;
                }

                state.activeTab = tabIndex;

                if(tabIndex === 1 && ! recommendedPosts.value.length) {
                    loadRecommended();
                }
            };

            const loadMorePosts = async () => {
                if (state.isLoading || state.isRecommendLoading || guestState.isLoading) return;
				try {
					// 访客：精选流下一页
					if (authStore.isGuest) {
						if (! guestState.isLoadingContent && ! guestState.noMore && guestPosts.value.length) {
							guestState.isLoadingContent = true;

							const hasMore = await guestFeedStore.loadNextPage();
                            guestState.noMore = !guestFeedStore.error && !hasMore;

							guestState.isLoadingContent = false;
						}

						return;
					}

					if(state.activeTab === 0) {
						if(! state.isLoadingContent && ! state.noMoreContent && timelinePosts.value.length) {
							state.isLoadingContent = true;

							await timelineStore.loadNextPage().then(function(response) {
								let content = response.data.data;

								if(content.length) {
									timelineStore.appendPosts(content);
								}
								else{
									state.noMoreContent = true;
								}
							}).catch((error) => {
                                state.error = true;
							});

							state.isLoadingContent = false;
						}
					}
					else {
						if(! state.isLoadingContent && ! state.noMoreRecommend && recommendedPosts.value.length) {
							state.isLoadingContent = true;

							explorePostsStore.filter.page += 1;

							const hasMore = await explorePostsStore.loadMorePosts();
                            state.noMoreRecommend = !explorePostsStore.error && !hasMore;

							state.isLoadingContent = false;
						}
					}
				} catch (error) {
                    state.error = true;
                } finally {
                    state.isLoadingContent = false;
                    guestState.isLoadingContent = false;
                }
            }

            const feedError = computed(() => state.error || (authStore.isGuest ? guestFeedStore.error : (state.activeTab === 0 ? timelineStore.error : explorePostsStore.error)));

            useInfiniteScroll({
                callback: () => { if (!feedError.value) loadMorePosts(); }
            });

            return {
                activePosts, activeUpdates, displayedPosts, hasMore, recommendationSource, switchSource,
                retryFeed,
                feedError,
                loadMorePosts,
                authStore: authStore,
                guestState: guestState,
                guestPosts: guestPosts,
                timelinePosts: timelinePosts,
                state: state,
                timelineNewPosts: timelineNewPosts,
                recommendedPosts: recommendedPosts,
                recommendedNewPosts: recommendedNewPosts,
                globalPinnedPosts: globalPinnedPosts,
                switchTab: switchTab,
                handlePostDelete: (postData) => {
                    postDeleter(postData, (postId) => {
                        colibriEventBus.emit('timeline:post-deleted', postId);
                    });
                },
                applyTimelineUpdate: () => {
                    timelineStore.applyUpdate();
                },
                applyRecommendedUpdate: () => {
                    explorePostsStore.applyUpdate();
                }
            };
        },
        components: {
            HomeSpotlight, DsButton, DsEmptyState,
            StoriesFeed: StoriesFeed,
            TimelinePublication: TimelinePublication,
            PublicationEditorTrigger: PublicationEditorTrigger,
            TimelinePublicationSkeleton: TimelinePublicationSkeleton,
            TimelineContainer: TimelineContainer,
            FollowRecommendationList: FollowRecommendationList,
            AdGridItem: AdGridItem,
            ScrollTopButton: ScrollTopButton,
            HomeHeader: HomeHeader,
            SidedContentLayout: SidedContentLayout,
            FeedUpdate: FeedUpdate
        }
    });
</script>
