<script setup>
import SolidTabs from '../design/SolidTabs.vue';

const section = defineModel({ type: String, required: true });
</script>

<template>
    <SolidTabs v-model="section" class="ios-tabs ios-editor-tabs"
        :label="$t('pages.create_title')" :options="[
            { value: 'image', label: $t('editor.main_menu.image.title') },
            { value: 'collection', label: $i18n.locale.startsWith('zh') ? '合集' : 'Collections' },
            { value: 'compliance', label: $i18n.locale.startsWith('zh') ? '合规' : $t('compliance.rating') },
            { value: 'schedule', label: $i18n.locale.startsWith('zh') ? '定时' : 'Schedule' }
        ]" />
</template>
