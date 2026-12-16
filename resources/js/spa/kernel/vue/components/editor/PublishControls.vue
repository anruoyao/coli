<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { GlassActionButton } from '@glass/glass-action-button.tsx';
import { GlassButton } from '@glass/glass-button.tsx';
import { GlassSlideToConfirm } from '@glass/glass-slide-to-confirm.tsx';
import { mountGlassIsland } from '@/kernel/services/liquid-glass/islands.js';

const props = defineProps({
    disabled: Boolean,
    desktop: Boolean,
    publishing: Boolean,
    scheduled: Boolean,
    submit: { type: Function, required: true },
});
const { locale } = useI18n();
const slide = ref(false);
const actionHost = ref(null);
const slideHost = ref(null);
const chinese = computed(() => locale.value.startsWith('zh'));
const publishLabel = computed(() => props.scheduled ? (chinese.value ? '定时发布' : 'Schedule post') : __t('editor.publish'));
const slideLabel = computed(() => {
    if (props.scheduled) return chinese.value ? '滑动定时发布' : 'Slide to schedule';
    return chinese.value ? '滑动发布' : 'Slide to publish';
});
const modeLabel = computed(() => props.desktop ? (chinese.value ? '滑动确认' : 'Slide to confirm') : slideLabel.value);
const help = computed(() => chinese.value ? '拖动滑块，或按住空格键确认' : 'Drag the slider or hold Space to confirm');
let actionIsland;
let slideIsland;

async function publish() {
    if (!await props.submit()) throw new Error('Publication failed');
}

function updateIslands() {
    const successLabel = props.scheduled ? (chinese.value ? '已安排发布' : 'Scheduled') : __t('toast.post_published');
    const actionProps = props.desktop ? {
        children: props.publishing ? __t('pages.loading') : publishLabel.value,
        'aria-busy': props.publishing,
        onClick: props.submit,
        disabled: props.disabled,
        size: 'lg',
        material: 'tinted',
        pull: false,
        className: 'desktop-composer__publish-button',
    } : {
        children: publishLabel.value,
        pendingLabel: __t('pages.loading'),
        successLabel,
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
        successLabel,
        errorLabel: __t('pages.retry'),
        hint: false,
        shimmer: false,
        mirror: false,
        className: props.desktop ? 'desktop-composer__publish-slider' : 'ios-editor-publish-slider',
        ...(props.desktop ? { fillClassName: 'desktop-composer__slider-fill' } : {}),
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
        else actionIsland = mountGlassIsland(actionHost.value, props.desktop ? GlassButton : GlassActionButton, actionProps);
    }
}

onMounted(() => {
    updateIslands();
});
watch(() => [props.disabled, props.scheduled, props.publishing, slide.value, locale.value], updateIslands, { flush: 'post' });
onBeforeUnmount(() => {
    actionIsland?.unmount();
    slideIsland?.unmount();
});
</script>

<template>
    <div v-if="!desktop && !slide" ref="actionHost" class="publish-control-island"></div>
    <div v-if="!desktop && slide" ref="slideHost" class="publish-control-island"></div>
    <button v-glass="{ material: 'tinted', pull: false }" type="button" class="ios-icon-button editor-publish-mode" :disabled="disabled" :title="modeLabel"
        :aria-label="modeLabel" :aria-pressed="slide" @click="slide = !slide">
        <SvgIcon name="hand" type="line" classes="size-5" aria-hidden="true" />
    </button>
    <div v-if="desktop && !slide" ref="actionHost" class="publish-control-island desktop-composer__action-host"></div>
    <div v-if="desktop && slide" ref="slideHost" class="publish-control-island desktop-composer__slide-host"></div>
    <p v-if="desktop && slide" class="desktop-composer__slide-help">{{ help }}</p>
</template>
