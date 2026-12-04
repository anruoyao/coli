import assert from 'node:assert/strict';
import test from 'node:test';
import { mediaPlaybackAction, replyCloseAction } from '../../resources/js/spa/apps/desktop/views/stories/parts/media/storyPlaybackState.js';

test('paused videos remain paused on readiness and watcher updates', () => {
    assert.equal(mediaPlaybackAction({ isPaused: true, replyFormOpen: false, ready: true }), 'pause');
    assert.equal(mediaPlaybackAction({ isPaused: true, replyFormOpen: false, ready: false }), 'pause');
});

test('reply form pauses media and readiness waits for user intent', () => {
    assert.equal(mediaPlaybackAction({ isPaused: false, replyFormOpen: true, ready: true }), 'pause');
    assert.equal(mediaPlaybackAction({ isPaused: false, replyFormOpen: true, ready: false }), 'pause');
    assert.equal(mediaPlaybackAction({ isPaused: false, replyFormOpen: false, ready: false }), 'wait');
    assert.equal(mediaPlaybackAction({ isPaused: false, replyFormOpen: false, ready: true }), 'play');
});

test('closing reply preserves prior playback through slow and ready frame states', () => {
    assert.equal(replyCloseAction({ wasPlaying: true, ready: false }), 'resume-on-load');
    assert.equal(replyCloseAction({ wasPlaying: true, ready: true }), 'resume');
    assert.equal(replyCloseAction({ wasPlaying: false, ready: false }), 'stay-paused');
    assert.equal(replyCloseAction({ wasPlaying: false, ready: true }), 'stay-paused');
});
