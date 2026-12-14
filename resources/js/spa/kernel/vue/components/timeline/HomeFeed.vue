<script setup>
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { useDeletePost } from '@/kernel/vue/composables/delete-post/index.js';
import SolidTabs from '@/kernel/vue/components/design/SolidTabs.vue';
import { DsButton, DsEmptyState } from '@/kernel/vue/components/design/index.js';
import LoadError from '@/kernel/vue/components/pages/LoadError.vue';
import FeedTabs from './FeedTabs.vue';
import FeedPlaceholder from './FeedPlaceholder.vue';
import PublicationEditorTrigger from './PublicationEditorTrigger.vue';
import { useHomeFeed } from './useHomeFeed.js';

const props = defineProps({ stores: { type: Object, required: true } });
const { authStore } = props.stores;
const { activeTab, activePosts, activeUpdates, globalPinnedPosts, current, feedError, recommendationSource,
    switchTab, switchSource, applyUpdate, loadMorePosts, retryFeed } = useHomeFeed(props.stores);
const { postDeleter } = useDeletePost();

function removePost(post) {
    if (authStore.isGuest) return;
    postDeleter(post, id => {
        colibriEventBus.emit('timeline:post-deleted', id);
        toastSuccess(__t('toast.media.post_deleted'));
    });
}
</script>

<template>
    <template v-if="!authStore.isGuest">
        <div class="ios-home-tools">
            <PublicationEditorTrigger :avatar="authStore.userData?.avatar_url" />
            <FeedTabs :active="activeTab" @select="switchTab" />
        </div>
        <SolidTabs v-if="activeTab === 1" :model-value="recommendationSource"
            :options="[
                { value: '', label: $t('tag.all_source') },
                { value: 'tags', label: $t('tag.followed_source') }
            ]"
            :label="$t('tag.followed_source')"
            :disabled="current.loading || current.paging"
            class="night-home-source-tabs"
            size="md"
            @update:model-value="switchSource" />
        <div class="ios-story-rail"><slot name="stories" /></div>
    </template>
    <FeedPlaceholder v-if="current.loading" />
    <template v-else>
        <template v-if="!authStore.isGuest">
            <slot v-for="post in globalPinnedPosts" :key="'pin_' + post.hash_id" name="post" :post="post" :pinned="true" :remove="() => removePost(post)" />
            <slot v-if="activeUpdates.length" name="updates" :posts="activeUpdates" :apply="applyUpdate" />
        </template>
        <slot v-for="(post, index) in activePosts" :key="post.hash_id" name="post" :post="post" :index="index" :pinned="false" :remove="() => removePost(post)" />
        <LoadError v-if="feedError" @retry="retryFeed" />
        <DsEmptyState v-else-if="!activePosts.length && (authStore.isGuest || !globalPinnedPosts.length)" role="status"
            :title="$t('pages.empty_feed')" :description="$t('pages.empty_feed_caption')">
            <template #icon><SvgIcon name="message-circle-02" type="line" classes="size-7" /></template>
            <RouterLink v-if="authStore.isGuest" :to="{ name: 'search_index' }" class="ds-button ds-button--secondary">{{ $t('labels.search') }}</RouterLink>
            <template v-else>
                <DsButton @click="colibriEventBus.emit('post-editor:open', {})">{{ $t('editor.new_post') }}</DsButton>
                <RouterLink :to="{ name: 'explore_posts' }" class="ds-button ds-button--secondary">{{ $t('labels.explore') }}</RouterLink>
            </template>
        </DsEmptyState>
        <div v-else-if="activePosts.length && current.hasMore" class="night-load-more">
            <DsButton variant="secondary" :loading="current.paging" @click="loadMorePosts">{{ $t('pages.load_more') }}</DsButton>
        </div>
    </template>
</template>
