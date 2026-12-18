<script setup>
import SolidTabs from '../design/SolidTabs.vue';

const section = defineModel({ type: String, required: true });
defineProps({ desktop: Boolean });
</script>

<template>
    <SolidTabs v-model="section" :class="desktop ? 'desktop-composer__tabs' : 'ios-editor-tabs'"
        :label="$t('pages.create_title')" :options="[
            { value: 'image', label: $t('editor.main_menu.image.title') },
            { value: 'collection', label: $t('editor.sections.collections') },
            { value: 'compliance', label: $t('editor.sections.compliance') },
            { value: 'schedule', label: $t('editor.sections.schedule') }
        ]" />
</template>
