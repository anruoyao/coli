import { computed, ref } from 'vue';

export function useEditorDraft(editorStore, authStore) {
    const status = ref('');
    const error = ref('');
    const storageKey = computed(() => `mariawk:post-draft:${authStore.userData.id}`);

    function saveDraft() {
        status.value = '';
        error.value = '';
        try {
            localStorage.setItem(storageKey.value, JSON.stringify({
                content: editorStore.draftPost.content || '',
                cosplay: editorStore.cosplay,
                marks: editorStore.marks,
                savedAt: new Date().toISOString()
            }));
            status.value = 'pages.draft_saved';
        } catch {
            error.value = 'pages.draft_failed';
        }
    }

    function restoreDraft() {
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey.value) || 'null');
            if (!saved || editorStore.mentionName || editorStore.quotePostId) return;
            if (typeof saved.content === 'string') {
                editorStore.draftPost.content = saved.content;
                editorStore.preservedPostData.content = saved.content;
            }
            if (saved.cosplay === null || (typeof saved.cosplay === 'object' && !Array.isArray(saved.cosplay))) {
                editorStore.cosplay = saved.cosplay;
            }
            if (saved.marks && typeof saved.marks === 'object') {
                editorStore.marks.contentRating = ['general', 'sensitive', 'nsfw'].includes(saved.marks.contentRating)
                    ? saved.marks.contentRating
                    : (saved.marks.isSensitive ? 'sensitive' : 'general');
                editorStore.marks.isAiGenerated = Boolean(saved.marks.isAiGenerated);
            }
            status.value = 'pages.draft_restored';
        } catch {
            error.value = 'pages.draft_failed';
        }
    }

    function clearDraft() {
        try { localStorage.removeItem(storageKey.value); }
        catch { error.value = 'pages.draft_failed'; }
        status.value = '';
    }

    return { draftStatus: status, draftError: error, saveDraft, restoreDraft, clearDraft };
}
