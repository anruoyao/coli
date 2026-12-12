import { computed, getCurrentInstance, onUnmounted, ref, watch } from 'vue';

export function useEditorDraft(editorStore, authStore) {
    const status = ref('');
    const error = ref('');
    const storageKey = computed(() => `mariawk:post-draft:${authStore.userData.id}`);
    let saveTimer = null;

    const canUseServer = () => typeof window !== 'undefined' && Boolean(authStore.userData?.id);

    const getApi = async () => (await import('@/kernel/services/api-client/native/index.js')).colibriAPI();

    const payload = () => ({
        content: editorStore.draftPost?.content || '',
        marks: editorStore.marks,
        type: editorStore.draftPost?.type || null,
        license: editorStore.draftPost?.license || null,
        shot_metadata: editorStore.draftPost?.shot_metadata || null,
        scheduled_at: editorStore.draftPost?.scheduled_at || null,
        relations: editorStore.draftPost?.relations || {}
    });

    const saveServerDraft = () => {
        if (! canUseServer()) return;

        getApi().then((api) => api.contentTools().with({
            payload: payload(),
            post_id: editorStore.draftPost?.id || null
        }).putTo(`post/drafts/${encodeURIComponent(authStore.userData.id)}`)).catch(() => {
            error.value = 'pages.draft_failed';
        });
    };

    const scheduleServerDraft = () => {
        if (! canUseServer()) return;
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveServerDraft, 20000);
    };

    function saveDraft() {
        status.value = '';
        error.value = '';
        try {
            localStorage.setItem(storageKey.value, JSON.stringify({
                ...payload(),
                savedAt: new Date().toISOString()
            }));
            status.value = 'pages.draft_saved';
            saveServerDraft();
        } catch {
            error.value = 'pages.draft_failed';
        }
    }

    function applyPayload(saved) {
        if (typeof saved.content === 'string') {
            editorStore.draftPost.content = saved.content;
            editorStore.preservedPostData.content = saved.content;
        }
        if (saved.marks && typeof saved.marks === 'object') {
            editorStore.marks.contentRating = ['general', 'sensitive', 'nsfw'].includes(saved.marks.contentRating)
                ? saved.marks.contentRating
                : (saved.marks.isSensitive ? 'sensitive' : 'general');
            editorStore.marks.isAiGenerated = Boolean(saved.marks.isAiGenerated);
        }
        ['license', 'shot_metadata', 'scheduled_at'].forEach((field) => {
            if (saved[field] !== undefined) editorStore.draftPost[field] = saved[field];
        });
    }

    function restoreLocalDraft() {
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey.value) || 'null');
            if (!saved || editorStore.mentionName || editorStore.quotePostId) return null;
            applyPayload(saved);
            return saved;
        } catch {
            error.value = 'pages.draft_failed';
            return null;
        }
    }

    async function restoreDraft() {
        const localDraft = restoreLocalDraft();
        if (localDraft) status.value = 'pages.draft_restored';

        if (! canUseServer() || editorStore.mentionName || editorStore.quotePostId) return;

        try {
            const response = await (await getApi()).contentTools().getFrom('post/drafts');
            const serverDraft = response.data.data.find((item) => item.key === String(authStore.userData.id));
            if (serverDraft?.payload) {
                applyPayload(serverDraft.payload);
                status.value = 'pages.draft_restored';
            }
        } catch {
            if (! localDraft) error.value = 'pages.draft_failed';
        }
    }

    function clearDraft() {
        clearTimeout(saveTimer);
        try { localStorage.removeItem(storageKey.value); }
        catch { error.value = 'pages.draft_failed'; }
        if (canUseServer()) {
            getApi().then((api) => api.contentTools().delete(`post/drafts/${encodeURIComponent(authStore.userData.id)}`)).catch(() => {});
        }
        status.value = '';
    }

    watch(() => ({
        content: editorStore.draftPost?.content,
        marks: editorStore.marks,
        license: editorStore.draftPost?.license,
        shot_metadata: editorStore.draftPost?.shot_metadata,
        scheduled_at: editorStore.draftPost?.scheduled_at
    }), scheduleServerDraft, { deep: true });

    if (getCurrentInstance()) onUnmounted(() => clearTimeout(saveTimer));

    return { draftStatus: status, draftError: error, saveDraft, restoreDraft, clearDraft };
}
