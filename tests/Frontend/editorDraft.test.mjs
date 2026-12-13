import assert from 'node:assert/strict';
import test from 'node:test';
import { reactive } from 'vue';
import { useEditorDraft } from '../../resources/js/spa/kernel/vue/composables/editor-draft/index.js';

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
