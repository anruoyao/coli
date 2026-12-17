import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';

export function useHomeFeed({ authStore, guestFeedStore, timelineStore, explorePostsStore, pinsStore, prefetch = false }) {
    const activeTab = ref(0);
    const page = () => reactive({ loading: false, paging: false, hasMore: true });
    const guest = page();
    const following = page();
    const recommended = page();
    const current = computed(() => authStore.isGuest ? guest : activeTab.value === 0 ? following : recommended);
    const store = computed(() => authStore.isGuest ? guestFeedStore : activeTab.value === 0 ? timelineStore : explorePostsStore);
    const activePosts = computed(() => store.value.posts);
    const feedError = computed(() => store.value.error);
    const recommendationSource = computed(() => explorePostsStore.filter.source || '');

    async function loadInitial(feed, status) {
        if (status.loading || status.paging || feed.posts.length) return;
        status.loading = true;
        status.hasMore = true;
        try {
            if (feed === explorePostsStore) {
                feed.resetFilter();
                await feed.fetchPosts();
            } else {
                await feed.initialLoad();
            }
        } catch {
            feed.error = true;
        } finally {
            status.loading = false;
        }
    }

    function switchTab(index) {
        if (index === activeTab.value) return;
        activeTab.value = index;
        if (index === 1) loadInitial(explorePostsStore, recommended);
    }

    function switchSource(source) {
        if (source === recommendationSource.value || recommended.loading || recommended.paging) return;
        explorePostsStore.setSource(source);
        loadInitial(explorePostsStore, recommended);
    }

    async function loadMorePosts() {
        // A response must always release the page that started it, even after a tab change.
        const status = current.value;
        const feed = store.value;
        if (status.loading || status.paging || !status.hasMore || !feed.posts.length) return;
        const generation = feed.generation;
        status.paging = true;
        feed.error = false;
        try {
            if (feed === timelineStore) {
                const { data } = await feed.loadNextPage();
                if (generation !== feed.generation) return;
                if (data.data.length) feed.appendPosts(data.data);
                else status.hasMore = false;
            } else if (feed === explorePostsStore) {
                feed.filter.page++;
                status.hasMore = await feed.loadMorePosts() || feed.error;
            } else {
                status.hasMore = await feed.loadNextPage() || feed.error;
            }
        } catch {
            if (generation === feed.generation) feed.error = true;
        } finally {
            status.paging = false;
        }
    }

    function retryFeed() {
        if (!activePosts.value.length) return loadInitial(store.value, current.value);
        return loadMorePosts();
    }

    useInfiniteScroll({ callback: () => { if (!feedError.value) return loadMorePosts(); } });

    let timer;
    let attempts = 0;
    let updating = false;
    function startTimeline() {
        loadInitial(timelineStore, following);
        if (prefetch) loadInitial(explorePostsStore, recommended);
        pinsStore.fetchGlobalPins();
        clearInterval(timer);
        timer = setInterval(async () => {
            const feed = store.value;
            if (authStore.isGuest || updating || !feed.posts.length) return;
            if (!feed.update.length && attempts > 10) return clearInterval(timer);
            updating = true;
            try {
                await feed.updateFeed();
                attempts++;
            } finally {
                updating = false;
            }
        }, 10 * 60 * 1000);
    }

    onMounted(() => {
        colibriEventBus.on('auth:login-succeeded', startTimeline);
        if (authStore.isGuest) loadInitial(guestFeedStore, guest);
        else startTimeline();
    });
    onUnmounted(() => {
        clearInterval(timer);
        colibriEventBus.off('auth:login-succeeded', startTimeline);
    });

    return {
        activeTab, activePosts, current, feedError, recommendationSource, switchTab, switchSource, loadMorePosts, retryFeed,
        activeUpdates: computed(() => store.value.update || []),
        applyUpdate: () => store.value.applyUpdate(),
        globalPinnedPosts: computed(() => pinsStore.posts)
    };
}
