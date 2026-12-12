<script setup>
import PostComplianceBadges from '@/kernel/vue/components/posts/PostComplianceBadges.vue';
import { postImage, postText } from './post-preview.js';

defineProps({
    posts: { type: Array, default: () => [] },
    query: { type: String, default: '' }
});

function fragments(text, query) {
    const keyword = query.trim();
    if (!keyword) return [{ text, match: false }];
    const parts = [];
    let offset = 0;
    let index;
    while ((index = text.toLocaleLowerCase().indexOf(keyword.toLocaleLowerCase(), offset)) !== -1) {
        parts.push({ text: text.slice(offset, index), match: false });
        parts.push({ text: text.slice(index, index + keyword.length), match: true });
        offset = index + keyword.length;
    }
    parts.push({ text: text.slice(offset), match: false });
    return parts;
}

function title(post) {
    return postText(post) || post.relations?.cosplay_work?.costume_version || post.relations?.user?.name || '';
}

function characterLabel(post) {
    const work = post.relations?.cosplay_work;
    return [work?.character?.name, work?.series?.name].filter(Boolean).join(' · ');
}

function authorLabel(post) {
    const user = post.relations.user;
    return `${user.name} · @${user.username}`;
}
</script>

<template>
    <div class="night-work-grid">
        <article v-for="post in posts" :key="post.id" class="night-work">
            <RouterLink
                :to="{ name: 'publication_index', params: { hash_id: post.hash_id } }"
                class="night-work-link"
            >
                <div class="night-work-image">
                    <img
                        v-if="postImage(post)"
                        :src="postImage(post)"
                        :alt="post.relations?.cosplay_work?.costume_version || post.relations?.user?.name || ''"
                        width="600" height="750" loading="lazy" decoding="async"
                    >
                    <div v-else class="night-work-text">
                        <span class="night-eyebrow">{{ $t(post.meta?.is_sensitive ? 'labels.sensitive_content.title' : `labels.media_type_labels.${post.type}`) }}</span>
                        <p>{{ postText(post).slice(0, 180) || $t('pages.work') }}</p>
                    </div>
                    <span v-if="post.type === 'video'" class="night-media-label">{{ $t('labels.media_type_labels.video') }}</span>
                </div>
                <h3 class="night-work-title">
                    <template v-for="(part, index) in fragments(title(post), query)" :key="index">
                        <mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template>
                    </template>
                </h3>
                <p v-if="characterLabel(post)" class="night-work-character">
                    <template v-for="(part, index) in fragments(characterLabel(post), query)" :key="index">
                        <mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template>
                    </template>
                </p>
            </RouterLink>
            <PostComplianceBadges :rating="post.content_rating" :ai="post.ai_generated && post.meta?.ai_badge_visible" />
            <RouterLink
                v-if="post.relations?.user?.username"
                :to="{ name: 'profile_index', params: { id: post.relations.user.username } }"
                class="night-work-author"
            >
                <template v-for="(part, index) in fragments(authorLabel(post), query)" :key="index">
                    <mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template>
                </template>
            </RouterLink>
        </article>
    </div>
</template>
