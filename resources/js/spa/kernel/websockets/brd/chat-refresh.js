// Chat broadcasts contain only identifiers. Always read through the authorized
// REST endpoint, coalescing a burst of invalidations into a single read lane.
export function createChatRefresh({ chatId, store, isCurrent, onUpdated, onDenied }) {
    let running = false;
    let queued = false;
    let foreignMessage = false;

    return async (event) => {
        if (!isCurrent() || String(event?.data?.chat_uuid) !== String(chatId)) return;

        queued = true;
        foreignMessage ||= String(event.data.user_id) !== String(store.viewerId());
        if (running) return;
        running = true;
        try {
            while (queued && isCurrent()) {
                const notify = foreignMessage;
                queued = false;
                foreignMessage = false;
                await store.fetchChatMessages(chatId);
                if (isCurrent()) onUpdated(notify);
            }
        } catch (error) {
            if (isCurrent() && [401, 403, 404].includes(error.response?.status)) onDenied();
        } finally {
            running = false;
        }
    };
}
