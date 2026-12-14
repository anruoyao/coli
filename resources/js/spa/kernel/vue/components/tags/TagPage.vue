<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { DsButton, DsEmptyState, DsSkeleton } from '../design/index.js';
import SolidTabs from '../design/SolidTabs.vue';
import WorkGrid from '../pages/WorkGrid.vue';

const props = defineProps({ slug: { type: String, required: true }, guest: Boolean });
const emit = defineEmits(['follow-changed']);
const router = useRouter();
const tag = ref(null);
const posts = ref([]);
const loading = ref(true);
const loadingMore = ref(false);
const error = ref(false);
const missing = ref(false);
const following = ref(false);
const more = ref(false);
const sort = ref('popular');
const view = ref('grid');
let generation = 0;
let page = 0;

async function load(reset = false) {
    if (!reset && (loading.value || loadingMore.value || !more.value)) return;
    if (reset) {
        generation++;
        posts.value = [];
        page = 0;
        loading.value = true;
        missing.value = false;
        tag.value = null;
        loadingMore.value = false;
    } else loadingMore.value = true;
    const token = generation;
    error.value = false;
    try {
        const [detail, result] = await Promise.all([
            reset ? colibriAPI().tags().getFrom(encodeURIComponent(props.slug)) : Promise.resolve(null),
            colibriAPI().tags().params({ sort: sort.value, page: page + 1 }).getFrom(`${encodeURIComponent(props.slug)}/posts`)
        ]);
        if (token !== generation) return;
        if (detail) tag.value = detail.data.data;
        const ids = new Set(posts.value.map(post => post.id));
        posts.value.push(...result.data.data.filter(post => !ids.has(post.id)));
        page++;
        more.value = result.data.meta.has_more;
    } catch (failure) {
        if (token === generation) {
            missing.value = failure.response?.status === 404;
            error.value = true;
        }
    } finally {
        if (token === generation) {
            loading.value = false;
            loadingMore.value = false;
        }
    }
}

async function toggleFollow() {
    if (props.guest) {
        colibriEventBus.emit('auth-gate:request', { returnTo: router.currentRoute.value.fullPath });
        return;
    }
    if (following.value || !tag.value) return;
    following.value = true;
    const token = generation;
    try {
        const request = colibriAPI().tags();
        const response = tag.value.is_following
            ? await request.delete(`${tag.value.slug}/follow`)
            : await request.sendTo(`${tag.value.slug}/follow`);
        if (token === generation) tag.value = response.data.data;
        emit('follow-changed');
    } catch (failure) { toastError(failure.response?.data?.message || __t('tag.error')); }
    finally { following.value = false; }
}

const removePost = id => { posts.value = posts.value.filter(post => post.id !== id); };
const refresh = () => load(true);
colibriEventBus.on('timeline:post-deleted', removePost);
colibriEventBus.on('auth:login-succeeded', refresh);
watch(() => [props.slug, sort.value], () => load(true), { immediate: true });
onBeforeUnmount(() => {
    generation++;
    colibriEventBus.off('timeline:post-deleted', removePost);
    colibriEventBus.off('auth:login-succeeded', refresh);
});
</script>

<template>
    <section class="night-tag-page">
        <DsSkeleton v-if="loading" variant="rect" height="180px" :label="$t('labels.loading')" />
        <DsEmptyState v-else-if="missing" :title="$t('tag.unavailable')" />
        <template v-else-if="tag">
            <header class="night-tag-header">
                <div><h1>#{{ tag.name }}</h1><p v-if="tag.description">{{ tag.description }}</p><p class="night-tag-stats">{{ $t('tag.posts', { count: tag.posts_count }) }} · {{ $t('tag.followers', { count: tag.followers_count }) }}</p></div>
                <DsButton :variant="tag.is_following ? 'secondary' : 'primary'" :loading="following" :aria-pressed="tag.is_following" @click="toggleFollow">{{ $t(tag.is_following ? 'tag.following' : 'tag.follow') }}</DsButton>
            </header>
            <div class="night-tag-controls">
                <SolidTabs v-model="sort" :options="[
                    { value: 'popular', label: $t('pages.popular') },
                    { value: 'latest', label: $t('pages.latest') }
                ]" :label="$t('pages.sort')" class="night-feed-tabs" size="md" />
                <SolidTabs v-model="view" :options="[
                    { value: 'grid', label: $t('tag.grid_view') },
                    { value: 'list', label: $t('tag.list_view') }
                ]" :label="$t('labels.view')" class="night-view-tabs" size="md" />
            </div>
            <WorkGrid v-if="posts.length && view === 'grid'" :posts="posts" />
            <div v-else-if="posts.length" class="night-tag-post-list"><slot v-for="post in posts" :key="post.id" name="post" :post="post" /></div>
            <DsEmptyState v-else-if="!error" :title="$t('tag.empty')" />
            <div v-if="more && !error" class="night-load-more"><DsButton variant="secondary" :loading="loadingMore" @click="load()">{{ $t('labels.load_more') }}</DsButton></div>
        </template>
        <div v-if="error && !missing" class="night-feedback night-feedback--error" role="alert"><p>{{ $t('tag.error') }}</p><DsButton variant="secondary" @click="load(posts.length === 0)">{{ $t('tag.retry') }}</DsButton></div>
    </section>
</template>
