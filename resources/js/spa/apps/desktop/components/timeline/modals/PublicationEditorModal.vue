<template>
    <DsModal v-if="state.isOpen" :model-value="state.isOpen" :title="$t('editor.new_post')" :close-label="$t('pages.close')" @close="closeEditor">
        <PublicationEditor :initial-section="state.section" />
    </DsModal>
</template>

<script>
    import { defineComponent, computed, reactive, onMounted, onUnmounted } from 'vue';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';

    import { usePostEditorStore } from '@D/store/timeline/editor.store.js';

    import DsModal from '@/kernel/vue/components/design/DsModal.vue';
    import PublicationEditor from '@D/components/timeline/editor/PublicationEditor.vue';

    export default defineComponent({
        setup: function() {
            const state = reactive({
                isOpen: false,
                section: null
            });

            const postEditorStore = usePostEditorStore();

            const openEditor = (data) => {
                state.section = data?.section ?? null;
                state.isOpen = true;
                
                if(data) {
                    if(data.initialType) {
                        postEditorStore.initialType = data.initialType;
                    }
    
                    if(data.mentionName) {
                        postEditorStore.mentionName = data.mentionName;
                    }
    
                    if(data.quotePostId) {
                        postEditorStore.quotePostId = data.quotePostId;
                    }
                }
            };

            const closeEditor = (data) => {
                state.isOpen = false;

                postEditorStore.finishEditing();
            };

            onMounted(() => {
                colibriEventBus.on('post-editor:open', openEditor);
                colibriEventBus.on('post-editor:close', closeEditor);
            });

            onUnmounted(() => {
                colibriEventBus.off('post-editor:open', openEditor);
                colibriEventBus.off('post-editor:close', closeEditor);
            });

            return {
                state: state,
                closeEditor: closeEditor
            };
        },
        components: {
            DsModal,
            PublicationEditor: PublicationEditor
        }
    });
</script>