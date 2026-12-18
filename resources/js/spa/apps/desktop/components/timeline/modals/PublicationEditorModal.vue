<template>
    <DsModal v-if="state.isOpen" class="desktop-composer-modal" :model-value="state.isOpen" :title="$t('editor.new_post')"
        :close-label="$t('pages.close')" :disabled="state.busy" muted-close @close="closeEditor">
        <PublicationEditor ref="editor" :key="state.session" :initial-section="state.section"
            :previous-draft-save="previousDraftSave" @busy-change="state.busy = $event" />
    </DsModal>
</template>

<script>
    import { defineComponent, reactive, ref, shallowRef, onMounted, onUnmounted, watch } from 'vue';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';

    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { usePostEditorStore } from '@D/store/timeline/editor.store.js';

    import DsModal from '@/kernel/vue/components/design/DsModal.vue';
    import PublicationEditor from '@D/components/timeline/editor/PublicationEditor.vue';

    export default defineComponent({
        setup: function() {
            const state = reactive({
                isOpen: false,
                busy: false,
                section: null,
                session: 0,
            });

            const authStore = useAuthStore();
            const editor = ref(null);
            const previousDraftSave = shallowRef(null);
            const postEditorStore = usePostEditorStore();

            const openEditor = (data = {}) => {
                if (state.isOpen) return;
                if (!authStore.authCheck) {
                    colibriEventBus.emit('auth-gate:request', {});
                    return;
                }
                postEditorStore.mentionName = data?.mentionName ?? null;
                postEditorStore.quotePostId = data?.quotePostId ?? null;
                if (data?.initialType) postEditorStore.initialType = data.initialType;
                postEditorStore.resetDraftPost();
                state.section = data?.section ?? null;
                state.session++;
                state.isOpen = true;
            };

            const closeEditor = () => {
                if (!state.isOpen) return;
                previousDraftSave.value = editor.value?.saveBeforeClose().catch(() => toastError(__t('pages.draft_failed'))) || null;
                state.isOpen = false;
                state.busy = false;
                postEditorStore.finishEditing();
            };

            watch(() => authStore.userData?.id, closeEditor);

            onMounted(() => {
                colibriEventBus.on('post-editor:open', openEditor);
                colibriEventBus.on('post-editor:close', closeEditor);
            });

            onUnmounted(() => {
                closeEditor();
                colibriEventBus.off('post-editor:open', openEditor);
                colibriEventBus.off('post-editor:close', closeEditor);
            });

            return {
                editor,
                previousDraftSave,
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

<style src="../editor/desktop-composer.css"></style>
