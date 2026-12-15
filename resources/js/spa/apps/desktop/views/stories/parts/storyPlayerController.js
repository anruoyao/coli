import { replyCloseAction } from './media/storyPlaybackState.js';

export function createStoryPlayerController(state, options = {}) {
    const requestFrame = options.requestAnimationFrame ?? globalThis.requestAnimationFrame ?? ((callback) => setTimeout(() => callback(Date.now()), 16));
    const cancelFrame = options.cancelAnimationFrame ?? globalThis.cancelAnimationFrame ?? clearTimeout;
    const now = options.now ?? Date.now;
    const onFrameFinish = options.onFrameFinish ?? (() => {});
    const onProgress = options.onProgress ?? (() => {});

    let animationFrameId = null;
    let frameToken = 0;
    let frameStartedAt = null;
    let remainingDuration = null;

    const clearTimer = () => {
        if (animationFrameId !== null) {
            cancelFrame(animationFrameId);
            animationFrameId = null;
        }
    };

    const stop = () => {
        clearTimer();
        frameToken++;
        if (state.frameData?.playable) {
            state.frameData.playable.playing = false;
        }
    };

    const clearFrame = () => {
        stop();
        frameStartedAt = null;
        remainingDuration = null;
        state.frameStartedAt = null;
        state.frameMediaReady = false;
    };

    const tick = (token) => {
        if (token !== frameToken || state.isPaused || state.replyFormOpen || ! state.frameMediaReady) {
            return;
        }

        const frame = state.frameData;
        if (! frame?.playable) {
            return;
        }

        const duration = frame.playable.duration;
        const timePassed = (now() - frameStartedAt) / 1000;
        frame.playable.leftDuration = Math.max(0, duration - timePassed);
        frame.playable.progress = Math.min((timePassed / duration) * 100, 100);
        onProgress(frame.playable);

        if (timePassed >= duration) {
            frame.playable.playing = false;
            frame.playable.played = true;
            frameStartedAt = null;
            remainingDuration = null;
            state.frameStartedAt = null;
            onFrameFinish();
            return;
        }

        animationFrameId = requestFrame(() => {
            animationFrameId = null;
            tick(token);
        });
    };

    const start = ({ reset = false } = {}) => {
        if (state.isPaused || state.replyFormOpen || ! state.frameMediaReady || ! state.frameData?.playable) {
            return;
        }
        if (animationFrameId !== null) {
            return;
        }

        const frame = state.frameData;
        const duration = frame.playable.duration;
        if (reset) {
            remainingDuration = duration;
        }
        if (remainingDuration !== null) {
            frameStartedAt = now() - (duration - remainingDuration) * 1000;
            remainingDuration = null;
        } else if (frameStartedAt === null) {
            frameStartedAt = now();
        }

        frame.playable.playing = true;
        frame.playable.played = false;
        state.frameStartedAt = frameStartedAt;
        const token = ++frameToken;
        animationFrameId = requestFrame(() => {
            animationFrameId = null;
            tick(token);
        });
    };

    const play = () => {
        state.isPaused = false;
        start();
    };

    const pause = () => {
        if (! state.isPaused && frameStartedAt !== null && state.frameData?.playable) {
            const elapsed = (now() - frameStartedAt) / 1000;
            remainingDuration = Math.max(0, state.frameData.playable.duration - elapsed);
            state.frameData.playable.leftDuration = remainingDuration;
            frameStartedAt = null;
        }
        state.isPaused = true;
        state.frameStartedAt = frameStartedAt;
        stop();
    };

    const resetForFrame = (shouldPlay) => {
        clearFrame();
        state.isPaused = ! shouldPlay;
    };

    const mediaLoaded = () => {
        state.frameMediaReady = true;
        if (state.replyFormOpen || state.isPaused) {
            return;
        }

        start({ reset: true });
    };

    const resumeReplyPlayback = (wasPlaying) => {
        const action = replyCloseAction({ wasPlaying, ready: state.frameMediaReady });
        if (action === 'stay-paused') {
            state.isPaused = true;
            stop();
            return;
        }

        state.isPaused = false;
        if (action === 'resume') {
            start();
        }
    };

    const dispose = () => {
        clearFrame();
    };

    return {
        clearFrame,
        dispose,
        mediaLoaded,
        pause,
        play,
        resetForFrame,
        resumeReplyPlayback,
        start,
        stop,
    };
}

export function createStoryPlayerApi(state, options = {}) {
    return Object.assign(state, createStoryPlayerController(state, options));
}
