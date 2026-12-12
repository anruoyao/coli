<script setup>
import PostComplianceBadges from '@/kernel/vue/components/posts/PostComplianceBadges.vue';
import ProgressiveImageLoader from '@/kernel/vue/components/media/image/ProgressiveImageLoader.vue';
import { useI18n } from 'vue-i18n';
import { postImage, postText } from './post-preview.js';

const { t, te, locale } = useI18n();

defineProps({
    posts: { type: Array, default: () => [] },
    query: { type: String, default: '' },
    view: { type: String, default: 'grid' }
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
    return postText(post) || post.relations?.user?.name || '';
}

function mediaLabel(post) {
    if (post.meta?.is_sensitive) return t('labels.sensitive_content.title');
    if (post.type === 'text') return locale.value.startsWith('zh') ? '文字' : 'Text';
    const key = `editor.main_menu.${post.type}.title`;
    return te(key) ? t(key) : t('pages.work');
}

function authorLabel(post) {
    const user = post.relations.user;
    return `${user.name} · @${user.username}`;
}
</script>

<template>
    <div class="night-work-grid" :class="`night-work-grid--${view}`">
        <article v-for="post in posts" :key="post.id" class="night-work">
            <RouterLink
                :to="{ name: 'publication_index', params: { hash_id: post.hash_id } }"
                class="night-work-link"
            >
                <div class="night-work-image">
                    <ProgressiveImageLoader
                        v-if="postImage(post)"
                        :src="postImage(post)"
                        :alt="post.relations?.user?.name || ''"
                        :width="600" :height="view === 'list' ? 450 : 750"
                    />
                    <div v-else class="night-work-text">
                        <span class="night-eyebrow">{{ mediaLabel(post) }}</span>
                        <p v-if="view === 'grid'">
                            <template v-for="(part, index) in fragments(postText(post).slice(0, 180) || $t('pages.work'), query)" :key="index">
                                <mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template>
                            </template>
                        </p>
                    </div>
                    <span v-if="post.type === 'video' && postImage(post)" class="night-media-label">{{ $t('editor.main_menu.video.title') }}</span>
                </div>
                <h3 v-if="view === 'list' || postImage(post)" class="night-work-title">
                    <template v-for="(part, index) in fragments(title(post), query)" :key="index">
                        <mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template>
                    </template>
                </h3>
            </RouterLink>
            <PostComplianceBadges :rating="post.content_rating" :ai="post.ai_generated && post.meta?.ai_badge_visible" />
            <RouterLink
                v-if="post.relations?.user?.username"
                :to="{ name: 'profile_index', params: { id: post.relations.user.username } }"
                :title="authorLabel(post)"
                class="night-work-author"
            >
                <template v-for="(part, index) in fragments(authorLabel(post), query)" :key="index">
                    <mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template>
                </template>
            </RouterLink>
        </article>
    </div>
</template>
