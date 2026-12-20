import { getCurrentInstance, onMounted, onUnmounted, ref, watch } from 'vue';

const databaseName = 'mariawk-editor-drafts';
const storeName = 'drafts';

// Media endpoints only update attachments. Read the other fields at response time
// so typing during an upload survives the round trip as well.
export async function fetchDraftPost({ initial = false, applyInitial, isActive = () => true } = {}) {
    const current = this.draftPost;
    const quotePostId = this.quotePostId;
    const api = (await import('@/kernel/services/api-client/native/index.js')).colibriAPI();
    if (!isActive() || this.draftPost !== current) return;
    let data;
    try {
        const response = await api.postEditor().params({ quoted_post_id: quotePostId }).getFrom('draft');
        data = response.data.data;
    } catch (error) {
        if (!isActive() || this.draftPost !== current) return;
        if (!initial) throw error;
        if (!applyInitial) this.draftPost = this.getDraftPostDefaultValue();
        toastError(error.response?.data?.message || __t('pages.draft_failed'));
        return;
    }
    if (!isActive() || this.draftPost !== current) return;
    if (initial && applyInitial) {
        applyInitial(data.draft);
        this.quotedPost = data.quoted_post || null;
        return;
    }
    if (!initial) {
        const { content, license, scheduled_at, shot_metadata } = current;
        this.preservedPostData = { content, license, scheduled_at, shot_metadata };
    }
    this.draftPost = { ...(data.draft || this.getDraftPostDefaultValue()), ...this.preservedPostData };
    if (data.quoted_post) this.quotedPost = data.quoted_post;
}

// The initial attachment response may arrive after the author has started editing.
// Merge its server-owned fields, without replacing locally changed form fields.
export function applyInitialPostDraft(editorStore, draft, canRestore) {
    if (!draft) return;
    const post = editorStore.draftPost;
    post.id = draft.id;
    post.type = draft.type;
    post.relations = draft.relations || {};
    if (canRestore('content') && !editorStore.mentionName && !editorStore.quotePostId && draft.content != null) post.content = draft.content;
    for (const field of ['license', 'scheduled_at', 'shot_metadata']) {
        if (canRestore(field) && draft[field] !== undefined) post[field] = draft[field];
    }
    if (canRestore('contentRating') && ['general', 'sensitive', 'nsfw'].includes(draft.content_rating)) {
        editorStore.marks.contentRating = draft.content_rating;
    }
    if (canRestore('isAiGenerated') && typeof draft.ai_generated === 'boolean') {
        editorStore.marks.isAiGenerated = draft.ai_generated;
    }
}

function normalizeDraft(draft) {
    if (draft.payload) return draft;
    const { key, savedAt, ...payload } = draft;
    return { payload, savedAt };
}

function mergeDraftFields(base, changes) {
    return { ...base, ...changes, marks: { ...base?.marks, ...changes.marks } };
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

const getDraftApi = async () => (await import('@/kernel/services/api-client/native/index.js')).colibriAPI();

export function useEditorDraft(editorStore, authStore, { preserveEdits = false, getApi = getDraftApi } = {}) {
    const status = ref('');
    const error = ref('');
    const userId = authStore.userData?.id;
    const storageKey = `mariawk:post-draft:${userId}`;
    let saveTimer = null;
    let localSaveTimer = null;
    let latestDraft = null;
    let disposed = false;
    let restoring = false;
    let waitingForLocalDraft = false;
    let waitingForServerDraft = false;
    let localDraftRead;
    let applyingRestore = false;
    const edited = new Set();

    const canUseServer = () => typeof window !== 'undefined' && Boolean(userId) && authStore.userData?.id === userId;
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
        try { localStorage.setItem(storageKey, JSON.stringify(draft)); saved = true; }
        catch { /* IndexedDB can still store the draft when local storage is full. */ }
        try { await writeIndexedDraft({ ...draft, key: storageKey }); saved = true; }
        catch { /* Fall back to localStorage when IndexedDB is disabled. */ }
        if (!saved) throw new Error('No local draft storage is available.');
    }

    async function saveServerDraft(draft = latestDraft) {
        if (disposed || waitingForServerDraft || !canUseServer() || !draft || draft.partial || !navigator.onLine) return;
        const post = editorStore.draftPost;
        try {
            const api = await getApi();
            if (disposed || waitingForServerDraft || !canUseServer() || post !== editorStore.draftPost) return;
            const response = await api.contentTools().with({
                payload: draft.payload,
                post_id: post?.id || null,
                client_updated_at: draft.savedAt,
            }).putTo(`post/drafts/${encodeURIComponent(userId)}`);
            if (disposed || post !== editorStore.draftPost || latestDraft !== draft) return;
            const serverDraft = response.data.data;
            const serverTimestamp = serverDraft.client_updated_at_precise || serverDraft.client_updated_at || serverDraft.updated_at;
            if (serverDraft.conflict && Date.parse(serverTimestamp) > Date.parse(draft.savedAt)) {
                const winner = { ...draft, payload: serverDraft.payload, savedAt: serverTimestamp };
                if (preserveEdits) {
                    const saved = draft.payload;
                    const current = payload();
                    if (saved.content !== current.content || saved.license !== current.license
                        || saved.scheduled_at !== current.scheduled_at || JSON.stringify(saved.marks) !== JSON.stringify(current.marks)
                        || JSON.stringify(saved.shot_metadata) !== JSON.stringify(current.shot_metadata)) return;
                }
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

    function editedFields(draftPayload) {
        const changes = { marks: {} };
        for (const field of edited) {
            if (Object.hasOwn(draftPayload.marks, field)) changes.marks[field] = draftPayload.marks[field];
            else changes[field] = draftPayload[field];
        }
        return changes;
    }

    function pendingSnapshot(base, changes, savedAt) {
        return {
            payload: mergeDraftFields(base?.payload, changes),
            baseSavedAt: base?.partial ? base.baseSavedAt : base?.savedAt,
            changes: mergeDraftFields(base?.partial ? base.changes || base.payload : undefined, changes),
            savedAt,
            partial: true,
        };
    }

    async function snapshotDraft() {
        // Vue proxies cannot be stored via IndexedDB's structured clone.
        const draftPayload = JSON.parse(JSON.stringify(payload()));
        const savedAt = new Date().toISOString();
        // Defaults in the editor cannot stand in for a cloud draft that has not loaded.
        const draft = waitingForServerDraft
            ? pendingSnapshot(latestDraft, editedFields(draftPayload), savedAt)
            : { payload: draftPayload, savedAt };
        await writeLocalDraft(draft);
        status.value = 'pages.draft_saved';
        error.value = '';
        return draft;
    }

    function scheduleSave() {
        if (disposed || applyingRestore || waitingForLocalDraft || (restoring && !preserveEdits)) return;
        clearTimeout(localSaveTimer);
        localSaveTimer = setTimeout(async () => {
            localSaveTimer = null;
            try {
                const draft = await snapshotDraft();
                if (disposed) return;
                clearTimeout(saveTimer);
                if (!draft.partial) saveTimer = setTimeout(() => saveServerDraft(draft), 20000);
            } catch {
                error.value = 'pages.draft_failed';
            }
        }, 500);
    }

    async function saveDraft() {
        clearTimeout(saveTimer);
        clearTimeout(localSaveTimer);
        localSaveTimer = null;
        try {
            await saveServerDraft(await snapshotDraft());
        } catch {
            error.value = 'pages.draft_failed';
        }
    }

    function applyRestoredDraft(apply, preserve = preserveEdits) {
        applyingRestore = true;
        try {
            apply(field => !preserve || !edited.has(field));
        } finally {
            applyingRestore = false;
        }
    }

    function applyPayload(saved, preserve = false) {
        applyRestoredDraft(canRestore => {
            if (canRestore('content') && typeof saved.content === 'string') {
                editorStore.draftPost.content = saved.content;
                editorStore.preservedPostData.content = saved.content;
            }
            if (saved.marks && typeof saved.marks === 'object') {
                if (canRestore('contentRating') && ('contentRating' in saved.marks || 'isSensitive' in saved.marks)) {
                    editorStore.marks.contentRating = ['general', 'sensitive', 'nsfw'].includes(saved.marks.contentRating)
                        ? saved.marks.contentRating
                        : (saved.marks.isSensitive ? 'sensitive' : 'general');
                }
                if (canRestore('isAiGenerated') && 'isAiGenerated' in saved.marks) {
                    editorStore.marks.isAiGenerated = Boolean(saved.marks.isAiGenerated);
                }
            }
            ['license', 'shot_metadata', 'scheduled_at'].forEach(field => {
                if (canRestore(field) && saved[field] !== undefined) editorStore.draftPost[field] = saved[field];
            });
        }, preserve);
    }

    async function readLocalDraft() {
        const candidates = [];
        let invalidLocalDraft = false;
        try {
            const local = JSON.parse(localStorage.getItem(storageKey) || 'null');
            if (local) candidates.push(normalizeDraft(local));
        } catch { invalidLocalDraft = true; }
        try {
            const indexed = await readIndexedDraft(storageKey);
            if (indexed) candidates.push(normalizeDraft(indexed));
        } catch { /* Use the localStorage copy. */ }
        if (invalidLocalDraft && !candidates.length) error.value = 'pages.draft_failed';
        return candidates.sort((a, b) => Date.parse(b.savedAt || 0) - Date.parse(a.savedAt || 0))[0] || null;
    }

    async function restoreDraft({ after, previousSave, onLocalReady } = {}) {
        if (disposed || restoring || editorStore.mentionName || editorStore.quotePostId) {
            onLocalReady?.();
            return;
        }
        restoring = true;
        waitingForLocalDraft = preserveEdits;
        waitingForServerDraft = preserveEdits && canUseServer();
        if (!preserveEdits) clearTimeout(localSaveTimer);
        const post = editorStore.draftPost;
        const isActive = () => !disposed && authStore.userData?.id === userId && (preserveEdits || post === editorStore.draftPost);
        try {
            localDraftRead = previousSave ? previousSave.then(readLocalDraft) : readLocalDraft();
            const localDraft = await localDraftRead;
            if (after) await after;
            if (!isActive()) return;
            if (localDraft) {
                if (!latestDraft || Date.parse(localDraft.savedAt) > Date.parse(latestDraft.savedAt)) latestDraft = localDraft;
                applyPayload(localDraft.payload, preserveEdits);
                status.value = 'pages.draft_restored';
            }
            waitingForLocalDraft = false;
            if (edited.size) scheduleSave();
            onLocalReady?.();
            if (canUseServer()) await restoreServerDraft(localDraft, isActive);
        } finally {
            waitingForLocalDraft = false;
            restoring = false;
        }
    }

    async function restoreServerDraft(localDraft, isActive) {
        try {
            const response = await (await getApi()).contentTools().getFrom('post/drafts');
            if (!isActive()) return;
            const serverDraft = response.data.data.find((item) => item.key === String(userId));
            waitingForServerDraft = false;
            if (!serverDraft?.payload) {
                if (edited.size || (preserveEdits && localDraft?.partial)) scheduleSave();
                return;
            }
            const localTime = Date.parse(localDraft?.savedAt || 0);
            const serverTime = Date.parse(serverDraft.client_updated_at_precise || serverDraft.client_updated_at || serverDraft.updated_at || 0);
            if (!localDraft || serverTime > localTime) {
                const winner = { payload: serverDraft.payload, savedAt: new Date(serverTime).toISOString() };
                applyPayload(winner.payload, preserveEdits);
                if (!edited.size) await writeLocalDraft(winner);
                status.value = localDraft ? 'pages.draft_conflict' : 'pages.draft_restored';
            } else if (localTime > serverTime || localDraft.partial) {
                if (localDraft.partial) {
                    // When the cloud copy is newer than the local base, only the actual edits win.
                    const merged = Date.parse(localDraft.baseSavedAt) > serverTime
                        ? localDraft.payload
                        : mergeDraftFields(serverDraft.payload, localDraft.changes || localDraft.payload);
                    const winner = { payload: merged, savedAt: localDraft.savedAt };
                    applyPayload(winner.payload, preserveEdits);
                    if (!edited.size) await writeLocalDraft(winner);
                }
                if (!edited.size) {
                    await saveServerDraft();
                    if (status.value !== 'pages.draft_conflict') status.value = 'pages.draft_conflict';
                }
            }
            if (edited.size) scheduleSave();
        } catch {
            if (!localDraft && isActive()) error.value = 'pages.draft_failed';
        }
    }

    async function clearDraft() {
        disposed = true;
        clearTimeout(saveTimer);
        clearTimeout(localSaveTimer);
        let removed = false;
        try { localStorage.removeItem(storageKey); removed = true; } catch { /* IndexedDB may still be available. */ }
        try { await deleteIndexedDraft(storageKey); removed = true; } catch { /* localStorage may still be available. */ }
        if (!removed) error.value = 'pages.draft_failed';
        if (canUseServer() && navigator.onLine) {
            getApi().then((api) => api.contentTools().delete(`post/drafts/${encodeURIComponent(userId)}`)).catch(() => {});
        }
        latestDraft = null;
        status.value = '';
    }

    async function saveBeforeClose() {
        if (disposed) return;
        disposed = true;
        clearTimeout(localSaveTimer);
        clearTimeout(saveTimer);
        if (authStore.userData?.id !== userId) return;
        if (!waitingForLocalDraft) {
            if (localSaveTimer) await snapshotDraft();
            return;
        }
        if (!edited.size) return;

        // The attachment request can still be pending when the editor closes. Store only
        // the changed fields so defaults cannot overwrite marks and metadata we haven't read.
        const needsReconciliation = waitingForServerDraft;
        const changes = editedFields(JSON.parse(JSON.stringify(payload())));
        const savedAt = new Date().toISOString();
        const localDraft = await localDraftRead;
        try {
            const newer = JSON.parse(localStorage.getItem(storageKey) || 'null');
            if (Date.parse(newer?.savedAt) > Date.parse(savedAt)) return;
        } catch { /* IndexedDB can still accept the edit. */ }
        await writeLocalDraft(needsReconciliation ? pendingSnapshot(localDraft, changes, savedAt) : {
            payload: mergeDraftFields(localDraft?.payload, changes),
            savedAt,
            partial: !localDraft || Boolean(localDraft.partial),
        });
    }

    function syncWhenOnline() {
        if (!latestDraft || latestDraft.partial || waitingForServerDraft) restoreDraft();
        else saveServerDraft(latestDraft);
    }

    if (preserveEdits) {
        watch(() => {
            const { content, marks, license, scheduled_at, shot_metadata } = payload();
            return { content, ...marks, license, scheduled_at, shot_metadata: JSON.stringify(shot_metadata || {}) };
        }, (current, previous) => {
            if (applyingRestore) return;
            Object.keys(current).forEach(field => {
                if (current[field] !== previous[field]) edited.add(field);
            });
        }, { flush: 'sync' });
    }

    watch(() => ({
        content: editorStore.draftPost?.content,
        type: editorStore.draftPost?.type,
        relations: editorStore.draftPost?.relations,
        marks: editorStore.marks,
        license: editorStore.draftPost?.license,
        shot_metadata: editorStore.draftPost?.shot_metadata,
        scheduled_at: editorStore.draftPost?.scheduled_at,
    }), scheduleSave, { deep: true, flush: 'sync' });

    if (getCurrentInstance()) {
        onMounted(() => window.addEventListener('online', syncWhenOnline));
        onUnmounted(() => {
            disposed = true;
            clearTimeout(saveTimer);
            clearTimeout(localSaveTimer);
            window.removeEventListener('online', syncWhenOnline);
        });
    }

    return { draftStatus: status, draftError: error, saveDraft, restoreDraft, clearDraft, applyRestoredDraft, saveBeforeClose };
}
