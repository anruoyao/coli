import assert from 'node:assert/strict';
import test from 'node:test';
import { reactive } from 'vue';
import { useEditorDraft } from '../../resources/js/spa/kernel/vue/composables/editor-draft/index.js';

function editor() {
    return reactive({
        draftPost: { content: '' },
        preservedPostData: {},
        cosplay: undefined,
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

test('saved text, cosplay and marks restore for the same account and clear after publishing', () => {
    globalThis.localStorage = storage();
    const author = reactive({ userData: { id: 1 } });
    const original = editor();
    original.draftPost.content = 'Work in progress';
    original.cosplay = { character_id: 12, credits: [{ role: 'photographer', name: 'Creator' }] };
    original.marks.contentRating = 'nsfw';
    const draft = useEditorDraft(original, author);
    draft.saveDraft();
    assert.equal(draft.draftStatus.value, 'pages.draft_saved');

    const restored = editor();
    const restoredDraft = useEditorDraft(restored, author);
    restoredDraft.restoreDraft();
    assert.equal(restored.draftPost.content, 'Work in progress');
    assert.equal(restored.preservedPostData.content, 'Work in progress');
    assert.equal(restored.cosplay.character_id, 12);
    assert.equal(restored.marks.contentRating, 'nsfw');
    assert.equal(restoredDraft.draftStatus.value, 'pages.draft_restored');
    restoredDraft.clearDraft();
    assert.equal(localStorage.getItem('mariawk:post-draft:1'), null);
});

test('drafts stay isolated by account and preserve explicit mention or quote entry points', () => {
    globalThis.localStorage = storage();
    const original = editor();
    original.draftPost.content = 'Account one';
    useEditorDraft(original, { userData: { id: 1 } }).saveDraft();
    const other = editor();
    useEditorDraft(other, { userData: { id: 2 } }).restoreDraft();
    assert.equal(other.draftPost.content, '');

    const mention = editor();
    mention.mentionName = 'creator';
    mention.draftPost.content = '@creator ';
    useEditorDraft(mention, { userData: { id: 1 } }).restoreDraft();
    assert.equal(mention.draftPost.content, '@creator ');
    const quote = editor();
    quote.quotePostId = 22;
    useEditorDraft(quote, { userData: { id: 1 } }).restoreDraft();
    assert.equal(quote.draftPost.content, '');
});

test('malformed drafts and unavailable browser storage produce local feedback', () => {
    globalThis.localStorage = storage();
    localStorage.setItem('mariawk:post-draft:1', '{malformed');
    const draft = useEditorDraft(editor(), { userData: { id: 1 } });
    draft.restoreDraft();
    assert.equal(draft.draftError.value, 'pages.draft_failed');
    localStorage.setItem = () => { throw new Error('Unavailable'); };
    draft.saveDraft();
    assert.equal(draft.draftError.value, 'pages.draft_failed');
    assert.equal(draft.draftStatus.value, '');
});
