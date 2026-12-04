import assert from 'node:assert/strict';
import test from 'node:test';
import { createStoryPlayerApi } from '../../resources/js/spa/apps/desktop/views/stories/parts/storyPlayerController.js';

function createHarness(frames, onFrameFinish = () => {}) {
    let now = 0;
    let nextId = 1;
    const callbacks = new Map();
    const state = {
        isPaused: false,
        replyFormOpen: false,
        frameMediaReady: false,
        frameIndex: 0,
        frameData: frames[0],
    };
    const player = createStoryPlayerApi(state, {
        now: () => now,
        requestAnimationFrame(callback) {
            const id = nextId++;
            callbacks.set(id, callback);
            return id;
        },
        cancelAnimationFrame(id) {
            callbacks.delete(id);
        },
        onFrameFinish,
    });

    return {
        player,
        state,
        advance(ms) {
            now += ms;
            const pending = [...callbacks.values()];
            callbacks.clear();
            pending.forEach((callback) => callback(now));
        },
        frameCount: () => callbacks.size,
    };
}

const makeFrames = (count = 2) => Array.from({ length: count }, (_, index) => ({
    id: index + 1,
    playable: { duration: 5, leftDuration: 0, progress: 0, playing: false, played: false },
}));

test('provided API contains controller methods and first-frame load schedules one RAF', () => {
    const harness = createHarness(makeFrames());
    assert.equal(harness.player, harness.state);
    assert.equal(typeof harness.player.mediaLoaded, 'function');
    assert.equal(typeof harness.player.resumeReplyPlayback, 'function');

    harness.player.resetForFrame(true);
    assert.equal(harness.state.isPaused, false);
    assert.equal(harness.state.frameMediaReady, false);
    harness.player.mediaLoaded();
    assert.equal(harness.state.isPaused, false);
    assert.equal(harness.frameCount(), 1);
    harness.player.start();
    assert.equal(harness.frameCount(), 1);
});

test('automatic frame finish carries play intent into next frame readiness', () => {
    const frames = makeFrames(2);
    const harness = createHarness(frames);
    harness.player.resetForFrame(true);
    harness.player.mediaLoaded();
    harness.advance(5000);

    harness.state.frameData = frames[1];
    harness.state.frameIndex = 1;
    harness.player.resetForFrame(true);
    assert.equal(harness.state.isPaused, false);
    assert.equal(harness.state.frameMediaReady, false);
    assert.equal(harness.state.frameStartedAt, null);
    assert.equal(harness.frameCount(), 0);

    harness.player.mediaLoaded();
    assert.equal(harness.frameCount(), 1);
});

test('normal play resumes from remaining duration after a long pause', () => {
    const harness = createHarness(makeFrames());
    harness.player.resetForFrame(true);
    harness.player.mediaLoaded();
    harness.advance(2000);
    harness.player.pause();

    assert.equal(harness.state.frameData.playable.leftDuration, 3);
    harness.advance(10000);
    harness.player.play();
    harness.advance(1000);

    assert.equal(harness.state.frameData.playable.leftDuration, 2);
    assert.equal(harness.state.frameData.playable.played, false);
});

test('reply playback resumes from remaining duration after a long pause', () => {
    const harness = createHarness(makeFrames());
    harness.player.resetForFrame(true);
    harness.player.mediaLoaded();
    harness.advance(2000);
    harness.player.pause();

    harness.state.replyFormOpen = true;
    harness.player.resumeReplyPlayback(true);
    harness.advance(10000);
    harness.state.replyFormOpen = false;
    harness.player.resumeReplyPlayback(true);
    harness.advance(1000);

    assert.equal(harness.state.frameData.playable.leftDuration, 2);
    assert.equal(harness.state.frameData.playable.played, false);
});

test('automatic finish callback advances to next frame and honors explicit manual pause intent', () => {
    const frames = makeFrames(2);
    let harness;
    let finishCount = 0;
    harness = createHarness(frames, () => {
        finishCount++;
        harness.state.frameData = frames[1];
        harness.state.frameIndex = 1;
        harness.player.resetForFrame(true);
    });
    harness.player.resetForFrame(true);
    harness.player.mediaLoaded();
    harness.advance(5000);

    assert.equal(finishCount, 1);
    assert.equal(harness.state.frameIndex, 1);
    assert.equal(harness.state.isPaused, false);
    harness.player.mediaLoaded();
    assert.equal(harness.frameCount(), 1);

    harness.player.pause();
    harness.state.frameData = makeFrames(2)[1];
    harness.player.resetForFrame(false);
    assert.equal(harness.state.isPaused, true);
    harness.player.mediaLoaded();
    assert.equal(harness.frameCount(), 0);
});

test('manual pause survives reply close and delayed media load', () => {
    const harness = createHarness(makeFrames());
    harness.player.resetForFrame(true);
    harness.player.mediaLoaded();
    harness.player.pause();

    harness.state.replyFormOpen = true;
    harness.player.resumeReplyPlayback(false);
    harness.state.replyFormOpen = false;
    harness.player.mediaLoaded();

    assert.equal(harness.state.isPaused, true);
    assert.equal(harness.frameCount(), 0);
});

test('reply opened during a new frame load resumes only the saved playing intent', () => {
    const frames = makeFrames(2);
    const harness = createHarness(frames);
    harness.player.resetForFrame(true);
    harness.player.mediaLoaded();
    harness.state.frameData = frames[1];
    harness.state.frameIndex = 1;
    harness.player.resetForFrame(true);

    harness.state.replyFormOpen = true;
    harness.player.resumeReplyPlayback(true);
    harness.state.replyFormOpen = false;
    assert.equal(harness.state.isPaused, false);
    assert.equal(harness.frameCount(), 0);
    harness.player.mediaLoaded();
    assert.equal(harness.frameCount(), 1);

    harness.state.replyFormOpen = true;
    harness.player.resumeReplyPlayback(false);
    harness.state.replyFormOpen = false;
    assert.equal(harness.state.isPaused, true);
    assert.equal(harness.frameCount(), 0);
});
