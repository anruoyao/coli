<script setup>
import { computed } from 'vue';
import { postImage, postText } from './post-preview.js';
import DsSkeleton from '../design/DsSkeleton.vue';

const props = defineProps({ posts: { type: Array, default: () => [] }, loading: Boolean });
const featured = computed(() => props.posts.filter((post, index, posts) => !post.is_ad && postImage(post) && posts.findIndex(item => item.id === post.id) === index).slice(0, 3));
</script>

<template>
    <section class="night-spotlight" :aria-label="$t('pages.spotlight')" :aria-busy="loading">
        <header class="night-page-heading">
            <p class="night-eyebrow">{{ $t('pages.community') }}</p>
            <h1>{{ $t('pages.home_title') }}</h1>
            <p>{{ $t('pages.home_caption') }}</p>
        </header>
        <div v-if="loading && !featured.length" class="night-hero-skeleton"><DsSkeleton variant="rect" height="100%" :label="$t('cosplay.loading')" /></div>
        <div v-else-if="featured.length" class="night-hero-grid">
            <RouterLink v-for="(post, index) in featured" :key="post.id" :to="{ name: 'publication_index', params: { hash_id: post.hash_id } }" class="night-hero" :class="{ 'night-hero--lead': index === 0 }">
                <img :src="postImage(post)" :alt="post.relations?.cosplay_work?.costume_version || post.relations.user.name" width="1200" height="900" :loading="index === 0 ? 'eager' : 'lazy'" :fetchpriority="index === 0 ? 'high' : 'auto'" decoding="async">
                <div class="night-hero-caption">
                    <span class="night-eyebrow">{{ $t(post.relations?.cosplay_work ? 'pages.character_work' : 'pages.spotlight') }}</span>
                    <h2>{{ post.relations?.cosplay_work?.character?.name || postText(post).slice(0, 70) || post.relations.user.name }}</h2>
                    <span>{{ post.relations.user.name }} <span aria-hidden="true">↗</span></span>
                </div>
            </RouterLink>
        </div>
        <nav class="night-section-links" :aria-label="$t('labels.explore')">
            <RouterLink :to="{ name: 'explore_cosplay' }">{{ $t('cosplay.characters') }} <span aria-hidden="true">↗</span></RouterLink>
            <RouterLink :to="{ name: 'collections_feed' }">{{ $t('collection.title') }} <span aria-hidden="true">↗</span></RouterLink>
        </nav>
    </section>
</template>
