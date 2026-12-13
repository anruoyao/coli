<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { GlassMenu } from '@thegw/liquidglass-vue';

const props = defineProps({
    post: { type: Object, required: true },
    detail: Boolean, quote: Boolean, translated: Boolean, translating: Boolean,
    pinPending: Boolean, bookmarkPending: Boolean
});
const emit = defineEmits(['select']);
const { t } = useI18n();
const items = computed(() => {
    const { meta, relations, content } = props.post;
    const item = (value, key, extra) => ({ value, label: t(key), ...extra });
    return [
        item('reaction', 'dd.add_reaction'),
        content && meta.is_translatable && item('translate', props.translated ? 'labels.show_untranslated' : 'dd.translate', { disabled: props.translating }),
        !props.detail && item('open', 'dd.post.open_post'),
        props.quote && item('quote', 'dd.post.quote_post'),
        props.quote && { value: 'mention', label: t('dd.post.mention_author', { name: `@${relations.user.name}` }) },
        item('collection', 'collection.add_to_collection'),
        item('bookmark', meta.activity?.bookmarked ? 'dd.post.unbookmark' : 'dd.post.bookmark', { disabled: props.bookmarkPending }),
        meta.permissions?.can_pin && item('pin', meta.profile_pinned ? 'dd.post.profile_unpin' : 'dd.post.profile_pin', { disabled: props.pinPending }),
        item('share', 'dd.post.share'), item('link', 'dd.post.copy_link'),
        content && item('content', 'dd.copy_text'),
        meta.permissions?.can_report && item('report', 'dd.post.report_post', { destructive: true }),
        meta.permissions?.can_delete && item('delete', 'dd.post.delete_post', { destructive: true })
    ].filter(Boolean);
});
</script>

<template>
    <GlassMenu mode="dropdown" align="end" tempo="quick" :label="t('pages.post_actions')" :items="items" @select="emit('select', $event)">
        <template #trigger>
            <SvgIcon name="dots-horizontal" classes="size-5" />
            <span class="sr-only">{{ t('pages.post_actions') }}</span>
        </template>
    </GlassMenu>
</template>
