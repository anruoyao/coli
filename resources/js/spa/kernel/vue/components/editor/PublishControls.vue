<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { GlassActionButton, GlassSlideToConfirm } from '@thegw/liquidglass-vue';

const props = defineProps({ disabled: Boolean, submit: { type: Function, required: true } });
const { locale } = useI18n();
const slide = ref(false);
const slideLabel = computed(() => locale.value.startsWith('zh') ? '滑动发布' : 'Slide to publish');

async function publish() {
    if (!await props.submit()) throw new Error('Publication failed');
}
</script>

<template>
    <GlassActionButton v-if="!slide" class="editor-publish" material="tinted" :tint="0.45" :action="publish" :disabled="disabled"
        :label="$t('editor.publish')" :pending-label="$t('pages.loading')" :success-label="$t('toast.post_published')"
        :retry-label="$t('pages.retry')" size="lg" />
    <GlassSlideToConfirm v-else :on-confirm="publish" :disabled="disabled" :label="slideLabel"
        :pending-label="$t('pages.loading')" :success-label="$t('toast.post_published')" :error-label="$t('pages.retry')"
        :hint="false" :shimmer="false" :mirror="false" class="ios-editor-publish-slider" />
    <button type="button" class="ios-icon-button editor-publish-mode" :disabled="disabled" :title="slideLabel"
        :aria-label="slideLabel" :aria-pressed="slide" @click="slide = !slide">
        <SvgIcon name="hand" type="line" classes="size-5" />
    </button>
</template>
