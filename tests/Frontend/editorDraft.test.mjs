import assert from 'node:assert/strict';
import test from 'node:test';
import { reactive } from 'vue';
import { applyInitialPostDraft, useEditorDraft } from '../../resources/js/spa/kernel/vue/composables/editor-draft/index.js';

function editor() {
    return reactive({
        draftPost: { content: '' },
        preservedPostData: {},
        marks: { contentRating: 'general', isAiGenerated: false },
        mentionName: null,
        quotePostId: null
    });
}

function storage() {
    const values = new Map();
    return {
        getItem: key => values.get(key) ?? null,
        setItem: (key, value) => values.set(key, value),
        removeItem: key => values.delete(key)
    };
}

test('saved fields restore for the same account and clear after publishing', async () => {
    globalThis.localStorage = storage();
    const author = reactive({ userData: { id: 1 } });
    const original = editor();
    original.draftPost.content = 'Work in progress';
    original.marks.contentRating = 'nsfw';
    original.draftPost.license = 'cc_by';
    original.draftPost.scheduled_at = '2027-01-01T08:30';
    original.draftPost.shot_metadata = { camera: 'studio' };
    const draft = useEditorDraft(original, author);
    await draft.saveDraft();
    assert.equal(draft.draftStatus.value, 'pages.draft_saved');

    const restored = editor();
    const restoredDraft = useEditorDraft(restored, author);
    await restoredDraft.restoreDraft();
    assert.equal(restored.draftPost.content, 'Work in progress');
    assert.equal(restored.preservedPostData.content, 'Work in progress');
    assert.equal(restored.marks.contentRating, 'nsfw');
    assert.equal(restored.draftPost.license, 'cc_by');
    assert.equal(restored.draftPost.scheduled_at, '2027-01-01T08:30');
    assert.deepEqual(restored.draftPost.shot_metadata, { camera: 'studio' });
    assert.equal(restoredDraft.draftStatus.value, 'pages.draft_restored');
    await restoredDraft.clearDraft();
    restored.draftPost = { content: '' };
    await new Promise(resolve => setTimeout(resolve, 550));
    assert.equal(localStorage.getItem('mariawk:post-draft:1'), null);
});

test('drafts stay isolated by account and preserve explicit mention or quote entry points', async () => {
    globalThis.localStorage = storage();
    const original = editor();
    original.draftPost.content = 'Account one';
    await useEditorDraft(original, { userData: { id: 1 } }).saveDraft();
    const other = editor();
    await useEditorDraft(other, { userData: { id: 2 } }).restoreDraft();
    assert.equal(other.draftPost.content, '');

    const mention = editor();
    mention.mentionName = 'creator';
    mention.draftPost.content = '@creator ';
    await useEditorDraft(mention, { userData: { id: 1 } }).restoreDraft();
    assert.equal(mention.draftPost.content, '@creator ');
    const quote = editor();
    quote.quotePostId = 22;
    await useEditorDraft(quote, { userData: { id: 1 } }).restoreDraft();
    assert.equal(quote.draftPost.content, '');
});

test('malformed drafts and unavailable browser storage produce local feedback', async () => {
    globalThis.localStorage = storage();
    localStorage.setItem('mariawk:post-draft:1', '{malformed');
    const draft = useEditorDraft(editor(), { userData: { id: 1 } });
    await draft.restoreDraft();
    assert.equal(draft.draftError.value, 'pages.draft_failed');
    localStorage.setItem = () => { throw new Error('Unavailable'); };
    await draft.saveDraft();
    assert.equal(draft.draftError.value, 'pages.draft_failed');
    assert.equal(draft.draftStatus.value, '');
});

test('early composer edits survive draft hydration and untouched legacy ratings restore', async () => {
    globalThis.localStorage = storage();
    const author = { userData: { id: 1 } };
    const original = editor();
    original.draftPost.content = 'Previous text';
    original.marks.contentRating = 'nsfw';
    original.draftPost.license = 'cc_by';
    await useEditorDraft(original, author).saveDraft();

    const current = editor();
    const draft = useEditorDraft(current, author, { preserveEdits: true });
    let resolveAttachments;
    const attachments = new Promise(resolve => { resolveAttachments = resolve; });
    const restoring = draft.restoreDraft({ after: attachments });
    current.draftPost.content = 'Typed before the request finished';
    current.marks.isAiGenerated = true;
    draft.applyRestoredDraft(canRestore => applyInitialPostDraft(current, {
        id: 31,
        type: 'image',
        relations: { media: [{ id: 91 }] },
        content: 'Server attachment draft text',
        ai_generated: false,
        scheduled_at: '2027-01-01T08:30',
    }, canRestore));
    assert.equal(current.draftPost.id, 31);
    assert.equal(current.draftPost.scheduled_at, '2027-01-01T08:30');
    assert.deepEqual(current.draftPost.relations.media, [{ id: 91 }]);
    resolveAttachments();
    await restoring;

    assert.equal(current.draftPost.content, 'Typed before the request finished');
    assert.equal(current.marks.contentRating, 'nsfw');
    assert.equal(current.marks.isAiGenerated, true);
    assert.equal(current.draftPost.license, 'cc_by');
    await draft.saveBeforeClose();
    assert.equal(JSON.parse(localStorage.getItem('mariawk:post-draft:1')).payload.content, current.draftPost.content);
});

test('closing while attachments load saves changed fields and preserves prior local draft fields', async () => {
    globalThis.localStorage = storage();
    const author = { userData: { id: 1 } };
    const original = editor();
    original.draftPost.content = 'Previous text';
    original.draftPost.license = 'cc_by';
    original.marks.contentRating = 'nsfw';
    await useEditorDraft(original, author).saveDraft();

    const current = editor();
    const draft = useEditorDraft(current, author, { preserveEdits: true });
    let resolveAttachments;
    const attachments = new Promise(resolve => { resolveAttachments = resolve; });
    const restoring = draft.restoreDraft({ after: attachments });
    current.draftPost.content = 'Closed before the request finished';
    current.marks.isAiGenerated = true;
    const previousSave = draft.saveBeforeClose();

    const restored = editor();
    await useEditorDraft(restored, author, { preserveEdits: true }).restoreDraft({ previousSave });
    resolveAttachments();
    await restoring;

    assert.equal(restored.draftPost.content, 'Closed before the request finished');
    assert.equal(restored.draftPost.license, 'cc_by');
    assert.deepEqual(restored.marks, { contentRating: 'nsfw', isAiGenerated: true });
});

test('saving or closing before cloud hydration keeps untouched fields from the newer draft', async (t) => {
    globalThis.window = {};
    Object.defineProperty(navigator, 'onLine', { value: true, configurable: true });
    t.after(() => {
        delete globalThis.window;
        delete navigator.onLine;
    });

    const author = { userData: { id: 1 } };
    const key = 'mariawk:post-draft:1';
    const remote = {
        key: '1',
        payload: { content: 'From another device', license: 'cc_by', marks: { contentRating: 'nsfw', isAiGenerated: false } },
        client_updated_at: '2026-01-02T08:00:00.000Z',
    };

    for (const explicitSave of [false, true]) {
        globalThis.localStorage = storage();
        if (explicitSave) localStorage.setItem(key, JSON.stringify({
            payload: { content: 'Older local copy', marks: { contentRating: 'general' } },
            savedAt: '2026-01-01T08:00:00.000Z',
        }));

        let finishRead;
        const slowRead = new Promise(resolve => { finishRead = resolve; });
        let loadedLocal;
        const localReady = new Promise(resolve => { loadedLocal = resolve; });
        const saved = [];
        const withPayload = data => ({ putTo: async () => { saved.push(data.payload); return { data: { data: remote } }; } });
        const getDraftApi = getFrom => async () => ({ contentTools: () => ({ getFrom, with: withPayload }) });

        const current = editor();
        const draft = useEditorDraft(current, author, { preserveEdits: true, getApi: getDraftApi(() => slowRead) });
        const restoring = draft.restoreDraft({ onLocalReady: loadedLocal });
        await localReady;
        current.marks.isAiGenerated = true;
        if (explicitSave) await draft.saveDraft();
        await draft.saveBeforeClose();
        assert.deepEqual(saved, []);
        assert.equal(JSON.parse(localStorage.getItem(key)).partial, true);

        const response = { data: { data: [remote] } };
        finishRead(response);
        await restoring;
        const reopened = editor();
        const next = useEditorDraft(reopened, author, { preserveEdits: true, getApi: getDraftApi(async () => response) });
        await next.restoreDraft();
        assert.equal(reopened.draftPost.content, remote.payload.content);
        assert.equal(reopened.draftPost.license, 'cc_by');
        assert.deepEqual(reopened.marks, { contentRating: 'nsfw', isAiGenerated: true });
        assert.deepEqual(saved, [{ ...remote.payload, marks: { contentRating: 'nsfw', isAiGenerated: true } }]);
        await next.saveBeforeClose();
    }
});
