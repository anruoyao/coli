<script setup>
import SolidTabs from '../design/SolidTabs.vue';

const section = defineModel({ type: String, required: true });
defineProps({ desktop: Boolean });
</script>

<template>
    <SolidTabs v-model="section" :class="desktop ? 'desktop-composer__tabs' : 'ios-editor-tabs'"
        :label="$t('pages.create_title')" :options="[
            { value: 'image', label: $t('editor.main_menu.image.title') },
            { value: 'collection', label: $i18n.locale.startsWith('zh') ? '合集' : 'Collections' },
            { value: 'compliance', label: $i18n.locale.startsWith('zh') ? '合规' : (desktop ? 'Compliance' : $t('compliance.rating')) },
            { value: 'schedule', label: $i18n.locale.startsWith('zh') ? '定时' : 'Schedule' }
        ]" />
</template>
