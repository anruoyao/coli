<template>
    <TimelineContainer class="night-page night-page--mobile night-home">
        <template v-if="!authStore.isGuest">

            <div class="ios-home-tools">
                <PublicationEditorTrigger :avatar="authStore.userData?.avatar_url" />
                <FeedTabs :active="state.activeTab" @select="switchTab" />
            </div>
            <div v-if="state.activeTab === 1" class="night-tag-source" :aria-label="$t('tag.followed_source')">
                <button v-for="source in ['', 'tags']" :key="source" type="button" class="night-tag-chip" :aria-pressed="recommendationSource === source" :disabled="state.isLoading || state.isRecommendLoading || state.isLoadingContent || state.isUpdating" @click="switchSource(source)">{{ $t(source ? 'tag.followed_source' : 'tag.all_source') }}</button>
            </div>
            <div class="ios-story-rail"><StoriesFeed /></div>

            <FeedPlaceholder v-if="state.isLoading || state.isRecommendLoading" />
            <template v-else>
                <TimelinePublication v-for="post in globalPinnedPosts" :key="'pin_' + post.hash_id" compact :postData="post" :isPinned="true" @delete="handlePostDelete(post)" />
                <FeedUpdate v-if="activeUpdates.length" :posts="activeUpdates" @click="state.activeTab === 0 ? applyTimelineUpdate() : applyRecommendedUpdate()" />
                <template v-for="(post, index) in activePosts" :key="post.hash_id">
                    <TimelinePublication compact :postData="post" @delete="handlePostDelete(post)" />
                    <FollowRecommendation v-if="(index + 1) % 35 === 0" />
                </template>
                <DsEmptyState v-if="!activePosts.length && !globalPinnedPosts.length && !feedError" role="status" :title="$t('pages.empty_feed')" :description="$t('pages.empty_feed_caption')">
                    <template #icon><SvgIcon name="message-circle-02" type="line" classes="size-7" /></template>
                    <DsButton @click="openEditor">{{ $t('editor.new_post') }}</DsButton>
                    <RouterLink :to="{ name: 'explore_posts' }" class="ds-button ds-button--secondary">{{ $t('labels.explore') }}</RouterLink>
                </DsEmptyState>
            </template>
        </template>
        <template v-else>
            <FeedPlaceholder v-if="guestState.isLoading || state.isLoading" />
            <template v-else>
                <TimelinePublication v-for="post in guestPosts" :key="post.hash_id" compact :postData="post" />
                <DsEmptyState v-if="!guestPosts.length && !feedError" role="status" :title="$t('pages.empty_feed')" :description="$t('pages.empty_feed_caption')">
                    <template #icon><SvgIcon name="message-circle-02" type="line" classes="size-7" /></template>
                    <RouterLink :to="{ name: 'search_index' }" class="ds-button ds-button--secondary">{{ $t('labels.search') }}</RouterLink>
                </DsEmptyState>
            </template>
        </template>
        <LoadError v-if="feedError" @retry="retryFeed" />
        <div v-else-if="displayedPosts.length && hasMore" class="night-load-more">
            <DsButton variant="secondary" :loading="state.isLoadingContent || guestState.isLoadingContent" @click="loadMorePost">{{ $t('pages.load_more') }}</DsButton>
        </div>
    </TimelineContainer>
</template>

<script>
    import FeedTabs from '@/kernel/vue/components/timeline/FeedTabs.vue';
    import PublicationEditorTrigger from '@/kernel/vue/components/timeline/PublicationEditorTrigger.vue';

    import { DsButton, DsEmptyState } from '@/kernel/vue/components/design/index.js';
    import { defineComponent, ref, reactive, onMounted, computed, onUnmounted } from 'vue';
    import { useTimelineStore } from '@M/store/timeline/timeline.store.js';
    import { usePinsStore } from '@M/store/timeline/pins.store.js';
    import { useGuestFeedStore } from '@M/store/timeline/guest-feed.store.js';
    import { useExplorePostsStore } from '@M/store/explore/posts.store.js';
    import { useAuthStore } from '@M/store/auth/auth.store.js';
    import { useDeletePost } from '@/kernel/vue/composables/delete-post/index.js';
    import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';

    import TimelinePublication from '@M/components/timeline/feed/TimelinePublication.vue';
    import FeedPlaceholder from '@/kernel/vue/components/timeline/FeedPlaceholder.vue';
    import LoadError from '@/kernel/vue/components/pages/LoadError.vue';
    import TimelineContainer from '@M/components/timeline/feed/TimelineContainer.vue';
    import StoriesFeed from '@M/components/stories/feed/StoriesFeed.vue';
    import FollowRecommendation from '@M/components/recommend/follow/FollowRecommendation.vue';
    import FeedUpdate from '@M/components/timeline/update/FeedUpdate.vue';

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
                noMoreRecommend: false
            });

            // 访客态加载状态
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
            const authStore = useAuthStore();
            const pinsStore = usePinsStore();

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
                // 访客：只加载精选公开流，不启动关注流/定时更新
                if (authStore.isGuest) {
                    state.isLoading = false;
                    guestState.isLoading = true;

                    await guestFeedStore.initialLoad();

                    guestState.isLoading = false;

                    return;
                }

                state.isLoading = true;

                // If they are loaded, we don't need to load them again.
                // Timeline will be update by feed update component.

                if(! timelinePosts.value.length) {
                    await timelineStore.initialLoad();
                }

                pinsStore.fetchGlobalPins();

                state.isLoading = false;

                // Update feed every 10 minutes.
                // 10 minutes are optimal for the feed update interval.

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

            // 访客面板登录成功后：初始化登录态时间线（当前视图无刷新切换）
            const onLoginSucceeded = async () => {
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
                    await loadMorePost();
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

                if(! recommendedPosts.value.length) {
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

            const loadMorePost = async () => {
                if (state.isLoading || state.isRecommendLoading || guestState.isLoading) return;
				try {
					// 访客态：加载精选流下一页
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
                callback: () => { if (!feedError.value) loadMorePost(); }
            });

            return {
                activePosts, activeUpdates, displayedPosts, hasMore, recommendationSource, switchSource,
                retryFeed,
                feedError,
                loadMorePost,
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
                openEditor: () => colibriEventBus.emit('post-editor:open', {}),
                handlePostDelete: (postData) => {
                    postDeleter(postData, (postId) => {
                        colibriEventBus.emit('timeline:post-deleted', postId);

                        toastSuccess(__t('toast.media.post_deleted'));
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
            DsButton, DsEmptyState, FeedTabs, PublicationEditorTrigger,
            TimelinePublication: TimelinePublication,
            FeedPlaceholder,
            LoadError,
            TimelineContainer: TimelineContainer,
            StoriesFeed: StoriesFeed,
            FollowRecommendation: FollowRecommendation,
            FeedUpdate: FeedUpdate,
        }
    });
</script>
