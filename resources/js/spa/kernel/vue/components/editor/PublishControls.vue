<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { GlassActionButton } from '@glass/glass-action-button.tsx';
import { GlassSlideToConfirm } from '@glass/glass-slide-to-confirm.tsx';
import { mountGlassIsland } from '@/kernel/services/liquid-glass/islands.js';

const props = defineProps({ disabled: Boolean, submit: { type: Function, required: true } });
const { locale } = useI18n();
const slide = ref(false);
const actionHost = ref(null);
const slideHost = ref(null);
const slideLabel = computed(() => locale.value.startsWith('zh') ? '滑动发布' : 'Slide to publish');
let actionIsland;
let slideIsland;

async function publish() {
    if (!await props.submit()) throw new Error('Publication failed');
}

function updateIslands() {
    const actionProps = {
        children: __t('editor.publish'),
        pendingLabel: __t('pages.loading'),
        successLabel: __t('toast.post_published'),
        errorLabel: __t('pages.retry'),
        onAction: publish,
        disabled: props.disabled,
        size: 'lg',
        material: 'tinted',
        className: 'editor-publish',
    };
    const slideProps = {
        children: slideLabel.value,
        onConfirm: publish,
        disabled: props.disabled,
        pendingLabel: __t('pages.loading'),
        successLabel: __t('toast.post_published'),
        errorLabel: __t('pages.retry'),
        hint: false,
        shimmer: false,
        mirror: false,
        className: 'ios-editor-publish-slider',
    };
    if (slide.value) {
        actionIsland?.unmount();
        actionIsland = null;
        if (slideIsland) slideIsland.update(slideProps);
        else slideIsland = mountGlassIsland(slideHost.value, GlassSlideToConfirm, slideProps);
    } else {
        slideIsland?.unmount();
        slideIsland = null;
        if (actionIsland) actionIsland.update(actionProps);
        else actionIsland = mountGlassIsland(actionHost.value, GlassActionButton, actionProps);
    }
}

onMounted(() => {
    updateIslands();
});
watch(() => [props.disabled, slide.value, locale.value], updateIslands, { flush: 'post' });
onBeforeUnmount(() => {
    actionIsland?.unmount();
    slideIsland?.unmount();
});
</script>

<template>
    <div v-if="!slide" ref="actionHost" class="publish-control-island"></div>
    <div v-else ref="slideHost" class="publish-control-island"></div>
    <button v-glass="{ material: 'tinted', pull: false }" type="button" class="ios-icon-button editor-publish-mode" :disabled="disabled" :title="slideLabel"
        :aria-label="slideLabel" :aria-pressed="slide" @click="slide = !slide">
        <SvgIcon name="hand" type="line" classes="size-5" />
    </button>
</template>
