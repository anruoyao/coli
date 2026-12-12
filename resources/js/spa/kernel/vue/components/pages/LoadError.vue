<script setup>
import { useI18n } from 'vue-i18n';
import DsButton from '../design/DsButton.vue';

defineProps({ page: Boolean });
defineEmits(['retry']);
const { t, te, locale } = useI18n();

// Bootstrap can fail alongside the translation request.
function label(key, zh, en) {
    return te(key) ? t(key) : locale.value.startsWith('zh') ? zh : en;
}
</script>

<template>
    <main v-if="page" class="social-error">
        <img :src="$embedder('assets.logos.url')" width="32" height="32" alt="">
        <h1 role="alert">{{ label('pages.error', '加载失败，请重试', 'Unable to load this page. Please try again.') }}</h1>
        <a class="ds-button ds-button--secondary" href="/">{{ label('labels.return_home', '返回首页', 'Return home') }}</a>
    </main>
    <div v-else class="night-feedback night-feedback--error" role="alert">
        <SvgIcon name="alert-triangle" type="line" classes="size-5 shrink-0" aria-hidden="true" />
        <p>{{ label('pages.error', '加载失败，请重试', 'Unable to load this page. Please try again.') }}</p>
        <DsButton variant="secondary" @click="$emit('retry')">{{ label('pages.retry', '重试', 'Retry') }}</DsButton>
    </div>
</template>
