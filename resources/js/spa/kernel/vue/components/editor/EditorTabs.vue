<script setup>
import { GlassTabs } from '@thegw/liquidglass-vue';

const section = defineModel({ type: String, required: true });
</script>

<template>
    <GlassTabs v-model="section" class="ios-tabs ios-editor-tabs" highlight-class-name="ios-tab-selection"
        :label="$t('pages.create_title')" :options="[
            { value: 'image', label: $t('editor.main_menu.image.title') },
            { value: 'collection', label: $t('collection.add_to_collection') },
            { value: 'compliance', label: $t('compliance.rating') },
            { value: 'schedule', label: $i18n.locale.startsWith('zh') ? '定时' : 'Schedule' }
        ]" />
</template>
