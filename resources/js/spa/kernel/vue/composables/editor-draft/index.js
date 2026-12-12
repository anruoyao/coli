import { computed, getCurrentInstance, onMounted, onUnmounted, ref, watch } from 'vue';

const databaseName = 'mariawk-editor-drafts';
const storeName = 'drafts';

function normalizeDraft(draft) {
    if (draft.payload) return draft;
    const { key, savedAt, ...payload } = draft;
    return { payload, savedAt };
}

function openDraftDatabase() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(databaseName, 1);
        request.onupgradeneeded = () => request.result.createObjectStore(storeName, { keyPath: 'key' });
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function readIndexedDraft(key) {
    const database = await openDraftDatabase();
    return new Promise((resolve, reject) => {
        const request = database.transaction(storeName).objectStore(storeName).get(key);
        request.onsuccess = () => resolve(request.result || null);
        request.onerror = () => reject(request.error);
    });
}

async function writeIndexedDraft(draft) {
    const database = await openDraftDatabase();
    return new Promise((resolve, reject) => {
        const transaction = database.transaction(storeName, 'readwrite');
        transaction.objectStore(storeName).put(draft);
        transaction.oncomplete = () => resolve();
        transaction.onerror = () => reject(transaction.error);
    });
}

async function deleteIndexedDraft(key) {
    const database = await openDraftDatabase();
    return new Promise((resolve, reject) => {
        const transaction = database.transaction(storeName, 'readwrite');
        transaction.objectStore(storeName).delete(key);
        transaction.oncomplete = () => resolve();
        transaction.onerror = () => reject(transaction.error);
    });
}

export function useEditorDraft(editorStore, authStore) {
    const status = ref('');
    const error = ref('');
    const storageKey = computed(() => `mariawk:post-draft:${authStore.userData.id}`);
    let saveTimer = null;
    let localSaveTimer = null;
    let latestDraft = null;

    const canUseServer = () => typeof window !== 'undefined' && Boolean(authStore.userData?.id);
    const getApi = async () => (await import('@/kernel/services/api-client/native/index.js')).colibriAPI();
    const payload = () => ({
        content: editorStore.draftPost?.content || '',
        marks: editorStore.marks,
        type: editorStore.draftPost?.type || null,
        license: editorStore.draftPost?.license || null,
        shot_metadata: editorStore.draftPost?.shot_metadata || null,
        scheduled_at: editorStore.draftPost?.scheduled_at || null,
        relations: editorStore.draftPost?.relations || {},
    });

    async function writeLocalDraft(draft) {
        latestDraft = draft;
        let saved = false;
        try { localStorage.setItem(storageKey.value, JSON.stringify(draft)); saved = true; }
        catch { /* IndexedDB can still store the draft when local storage is full. */ }
        try { await writeIndexedDraft({ ...draft, key: storageKey.value }); saved = true; }
        catch { /* Fall back to localStorage when IndexedDB is disabled. */ }
        if (!saved) throw new Error('No local draft storage is available.');
    }

    async function saveServerDraft(draft = latestDraft) {
        if (!canUseServer() || !draft || !navigator.onLine) return;
        try {
            const api = await getApi();
            const response = await api.contentTools().with({
                payload: draft.payload,
                post_id: editorStore.draftPost?.id || null,
                client_updated_at: draft.savedAt,
            }).putTo(`post/drafts/${encodeURIComponent(authStore.userData.id)}`);
            const serverDraft = response.data.data;
            const serverTimestamp = serverDraft.client_updated_at_precise || serverDraft.client_updated_at || serverDraft.updated_at;
            if (serverDraft.conflict && Date.parse(serverTimestamp) > Date.parse(draft.savedAt)) {
                const winner = { ...draft, payload: serverDraft.payload, savedAt: serverTimestamp };
                applyPayload(winner.payload);
                await writeLocalDraft(winner);
                status.value = 'pages.draft_conflict';
            } else {
                status.value = 'pages.draft_saved';
            }
        } catch {
            if (navigator.onLine) error.value = 'pages.draft_failed';
        }
    }

    async function snapshotDraft() {
        const draftPayload = payload();
        const draft = { payload: draftPayload, savedAt: new Date().toISOString() };
        await writeLocalDraft(draft);
        status.value = 'pages.draft_saved';
        error.value = '';
        return draft;
    }

    function scheduleSave() {
        clearTimeout(localSaveTimer);
        localSaveTimer = setTimeout(async () => {
            try {
                const draft = await snapshotDraft();
                clearTimeout(saveTimer);
                saveTimer = setTimeout(() => saveServerDraft(draft), 20000);
            } catch {
                error.value = 'pages.draft_failed';
            }
        }, 500);
    }

    async function saveDraft() {
        clearTimeout(saveTimer);
        clearTimeout(localSaveTimer);
        try {
            await saveServerDraft(await snapshotDraft());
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

    async function readLocalDraft() {
        const candidates = [];
        try {
            const indexed = await readIndexedDraft(storageKey.value);
            if (indexed) candidates.push(normalizeDraft(indexed));
        } catch { /* Read the localStorage copy below. */ }
        try {
            const local = JSON.parse(localStorage.getItem(storageKey.value) || 'null');
            if (local) candidates.push(normalizeDraft(local));
        } catch { /* Ignore malformed local storage data. */ }
        return candidates.sort((a, b) => Date.parse(b.savedAt || 0) - Date.parse(a.savedAt || 0))[0] || null;
    }

    async function restoreDraft() {
        if (editorStore.mentionName || editorStore.quotePostId) return;
        const localDraft = await readLocalDraft();
        if (localDraft) {
            latestDraft = localDraft;
            applyPayload(localDraft.payload || localDraft);
            status.value = 'pages.draft_restored';
        }
        if (!canUseServer()) return;

        try {
            const response = await (await getApi()).contentTools().getFrom('post/drafts');
            const serverDraft = response.data.data.find((item) => item.key === String(authStore.userData.id));
            if (!serverDraft?.payload) return;
            const localTime = Date.parse(localDraft?.savedAt || 0);
            const serverTime = Date.parse(serverDraft.client_updated_at_precise || serverDraft.client_updated_at || serverDraft.updated_at || 0);
            if (!localDraft || serverTime > localTime) {
                const winner = { payload: serverDraft.payload, savedAt: new Date(serverTime).toISOString() };
                applyPayload(winner.payload);
                await writeLocalDraft(winner);
                status.value = localDraft ? 'pages.draft_conflict' : 'pages.draft_restored';
            } else if (localTime > serverTime) {
                await saveServerDraft(localDraft);
                if (status.value !== 'pages.draft_conflict') status.value = 'pages.draft_conflict';
            }
        } catch {
            if (!localDraft) error.value = 'pages.draft_failed';
        }
    }

    async function clearDraft() {
        clearTimeout(saveTimer);
        clearTimeout(localSaveTimer);
        let removed = false;
        try { localStorage.removeItem(storageKey.value); removed = true; } catch { /* IndexedDB may still be available. */ }
        try { await deleteIndexedDraft(storageKey.value); removed = true; } catch { /* localStorage may still be available. */ }
        if (!removed) error.value = 'pages.draft_failed';
        if (canUseServer() && navigator.onLine) {
            getApi().then((api) => api.contentTools().delete(`post/drafts/${encodeURIComponent(authStore.userData.id)}`)).catch(() => {});
        }
        latestDraft = null;
        status.value = '';
    }

    function syncWhenOnline() {
        if (latestDraft) saveServerDraft(latestDraft);
        else restoreDraft();
    }

    watch(() => ({
        content: editorStore.draftPost?.content,
        type: editorStore.draftPost?.type,
        relations: editorStore.draftPost?.relations,
        marks: editorStore.marks,
        license: editorStore.draftPost?.license,
        shot_metadata: editorStore.draftPost?.shot_metadata,
        scheduled_at: editorStore.draftPost?.scheduled_at,
    }), scheduleSave, { deep: true });

    if (getCurrentInstance()) {
        onMounted(() => window.addEventListener('online', syncWhenOnline));
        onUnmounted(() => {
            clearTimeout(saveTimer);
            clearTimeout(localSaveTimer);
            window.removeEventListener('online', syncWhenOnline);
        });
    }

    return { draftStatus: status, draftError: error, saveDraft, restoreDraft, clearDraft };
}
