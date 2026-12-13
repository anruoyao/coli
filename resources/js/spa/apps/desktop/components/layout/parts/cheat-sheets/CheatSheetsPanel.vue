<script setup>
import { defineAsyncComponent, onUnmounted } from 'vue';
import { DsModal } from '@/kernel/vue/components/design/index.js';
import { useCheatSheet } from '@D/core/composables/cheat-sheet/index.js';

const MarkdownCheatSheet = defineAsyncComponent(() => import('@/kernel/vue/components/cheat-sheets/MarkdownCheatSheet.vue'));
const { closeCheatSheetPanel, isOpen } = useCheatSheet();
onUnmounted(closeCheatSheetPanel);
</script>

<template>
    <DsModal v-if="isOpen" :model-value="isOpen" :title="$t('labels.text_formatting')"
        :close-label="$t('pages.close')" @close="closeCheatSheetPanel">
        <MarkdownCheatSheet />
    </DsModal>
</template>
