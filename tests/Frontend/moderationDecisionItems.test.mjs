import assert from 'node:assert/strict';
import test from 'node:test';
import { moderationDecisionItems } from '../../resources/js/admin/moderation.js';

const selected = { item: 'report:12', checkbox: { checked: true } };
const preview = { item: 'post:12', checkbox: { checked: false } };
const rows = [selected, preview];

test('single decision uses only the current preview and preserves checked rows', () => {
    assert.deepEqual(moderationDecisionItems(rows, 'single', 1), [preview]);
    assert.equal(preview.checkbox.checked, false);
    assert.equal(selected.checkbox.checked, true);
    assert.deepEqual(moderationDecisionItems(rows, 'single', -1), []);
});

test('batch decision never falls back to a preview', () => {
    assert.deepEqual(moderationDecisionItems(rows, 'batch', 1), [selected]);
    assert.deepEqual(moderationDecisionItems([preview], 'batch', 0), []);
});
