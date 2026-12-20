<template>
    <DsModal class="desktop-composer-modal" :model-value="state.isOpen" :title="$t('editor.new_post')"
        :close-label="$t('pages.close')" :disabled="state.busy" muted-close composer-motion
        @close="closeEditor" @after-leave="finishClosing">
        <PublicationEditor ref="editor" :key="state.session" :initial-section="state.section"
            :previous-draft-save="previousDraftSave" @busy-change="state.busy = $event" />
    </DsModal>
</template>

<script>
    import { defineComponent, reactive, ref, shallowRef, onMounted, onBeforeUnmount, watch } from 'vue';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';

    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { usePostEditorStore } from '@D/store/timeline/editor.store.js';

    import DsModal from '@/kernel/vue/components/design/DsModal.vue';
    import PublicationEditor from '@D/components/timeline/editor/PublicationEditor.vue';

    export default defineComponent({
        setup: function() {
            const state = reactive({
                isOpen: false,
                closing: false,
                busy: false,
                section: null,
                session: 0,
            });

            const authStore = useAuthStore();
            const editor = ref(null);
            const previousDraftSave = shallowRef(null);
            const postEditorStore = usePostEditorStore();

            const openEditor = (data = {}) => {
                if (state.isOpen || state.closing) return;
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
                const currentEditor = editor.value;
                previousDraftSave.value = currentEditor?.saveBeforeClose().catch(() => toastError(__t('pages.draft_failed'))) || null;
                state.isOpen = false;
                state.closing = true;
                if (!currentEditor) finishClosing();
            };

            const finishClosing = () => {
                if (!state.closing) return;
                state.closing = false;
                state.busy = false;
                postEditorStore.finishEditing();
                colibriEventBus.emit('post-editor:closed');
            };

            watch(() => authStore.userData?.id, () => {
                closeEditor();
                finishClosing();
                previousDraftSave.value = null;
            });

            onMounted(() => {
                colibriEventBus.on('post-editor:open', openEditor);
                colibriEventBus.on('post-editor:close', closeEditor);
            });

            onBeforeUnmount(() => {
                closeEditor();
                finishClosing();
                colibriEventBus.off('post-editor:open', openEditor);
                colibriEventBus.off('post-editor:close', closeEditor);
            });

            return {
                editor,
                previousDraftSave,
                state: state,
                closeEditor, finishClosing,
            };
        },
        components: {
            DsModal,
            PublicationEditor: PublicationEditor
        }
    });
</script>

<style src="../editor/desktop-composer.css"></style>
