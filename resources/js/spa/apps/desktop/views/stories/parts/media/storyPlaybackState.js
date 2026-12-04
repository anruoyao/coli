export function mediaPlaybackAction({ isPaused, replyFormOpen, ready }) {
    if (replyFormOpen || isPaused) {
        return 'pause';
    }

    return ready ? 'play' : 'wait';
}

export function replyCloseAction({ wasPlaying, ready }) {
    if (! wasPlaying) {
        return 'stay-paused';
    }

    return ready ? 'resume' : 'resume-on-load';
}
