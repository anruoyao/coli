<script setup>
import { GlassActionButton, GlassSlideToConfirm } from '@thegw/liquidglass-vue';

const props = defineProps({ disabled: Boolean, submit: { type: Function, required: true } });
async function publish() {
    if (!await props.submit()) throw new Error('Publication failed');
}
</script>

<template>
    <GlassActionButton :action="publish" :disabled="disabled" :label="$t('editor.publish')"
        :pending-label="$t('pages.loading')" :success-label="$t('toast.post_published')"
        :error-label="$t('pages.publish_failed')" :retry-label="$t('pages.retry')" size="lg" />
    <GlassSlideToConfirm :on-confirm="publish" :disabled="disabled" :label="$t('editor.publish')"
        :pending-label="$t('pages.loading')" :success-label="$t('toast.post_published')"
        :error-label="$t('pages.publish_failed')" :hint="false" :shimmer="false" class="ios-editor-publish-slider" />
</template>
