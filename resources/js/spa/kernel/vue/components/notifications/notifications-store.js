import { defineStore } from 'pinia';

const pendingWrites = new WeakMap();
const pendingMarkAll = new WeakMap();
const pendingUnreadCount = new WeakMap();

function serializeWrite(store, write) {
    const pending = (pendingWrites.get(store) ?? Promise.resolve()).then(write);
    pendingWrites.set(store, pending);
    const clear = () => {
        if (pendingWrites.get(store) === pending) pendingWrites.delete(store);
    };
    void pending.then(clear, clear);
    return pending;
}

function markGroupsRead(groups, ids) {
    return groups.map(group => {
        const items = group.items.map(item => !item.is_read && (!ids || ids.has(item.id))
            ? { ...item, is_read: true }
            : item);
        const unread = items.filter(item => !item.is_read).length;
        return { ...group, items, unread_count: unread, is_read: unread === 0 };
    });
}

function unreadCountFrom(response) {
    const count = response?.data?.data;
    if (!Number.isSafeInteger(count?.raw) || count.raw < 0 || !['string', 'number'].includes(typeof count.formatted)) {
        throw new Error('Invalid unread notification count');
    }
    return count;
}

export function createNotificationsStore(id, notificationsApi) {
    return defineStore(id, {
        state: () => ({
            isOpen: false,
            unreadCount: { formatted: 0, raw: 0 },
            notificationsBySource: { all: [], mentions: [], important: [] },
            listRequests: { all: 0, mentions: 0, important: 0 },
            listRevision: 0,
            unreadRevision: 0,
            markingAllRead: false,
        }),
        actions: {
            openNotifications() { this.isOpen = true; },
            closeNotifications() { this.isOpen = false; },
            async fetchNotifications(source = 'all') {
                const request = ++this.listRequests[source];
                while (request === this.listRequests[source]) {
                    await pendingWrites.get(this);
                    if (request !== this.listRequests[source]) return true;
                    const revision = this.listRevision;
                    try {
                        const response = await notificationsApi().getFrom(source);
                        await pendingWrites.get(this);
                        if (request !== this.listRequests[source]) return true;
                        // A list request can precede a successful write but arrive after it.
                        if (revision !== this.listRevision) continue;
                        if (!Array.isArray(response?.data?.data)) return false;
                        this.notificationsBySource[source] = response.data.data;
                        return true;
                    } catch {
                        return request !== this.listRequests[source];
                    }
                }
                return true;
            },
            fetchUnreadCount(invalidate = false) {
                // Broadcast counts are snapshots and may arrive after a read. Use them only
                // as invalidations, and coalesce refreshes when several events arrive at once.
                if (invalidate) this.unreadRevision++;
                const active = pendingUnreadCount.get(this);
                if (active) return active;

                const refresh = async () => {
                    let revision;
                    do {
                        revision = this.unreadRevision;
                        try {
                            const response = await notificationsApi().getFrom('unread/count');
                            if (revision === this.unreadRevision) this.unreadCount = unreadCountFrom(response);
                        } catch {
                            // Keep the last confirmed count when the refresh fails.
                        }
                    } while (revision !== this.unreadRevision);
                };
                const pending = refresh().finally(() => pendingUnreadCount.delete(this));
                pendingUnreadCount.set(this, pending);
                return pending;
            },
            markRead(ids) {
                if (!ids.length) return Promise.resolve(true);
                return this.writeReadState(ids);
            },
            markAllRead() {
                const active = pendingMarkAll.get(this);
                if (active) return active;
                this.markingAllRead = true;
                const pending = this.writeReadState().finally(() => {
                    pendingMarkAll.delete(this);
                    this.markingAllRead = false;
                });
                pendingMarkAll.set(this, pending);
                return pending;
            },
            writeReadState(ids) {
                return serializeWrite(this, async () => {
                    const revision = this.unreadRevision;
                    try {
                        const api = notificationsApi();
                        const response = await (ids ? api.with({ ids }).patchTo('read') : api.patchTo('read/all'));
                        const count = unreadCountFrom(response);
                        const readIds = ids && new Set(ids);
                        this.listRevision++;
                        for (const source of Object.keys(this.notificationsBySource)) {
                            this.notificationsBySource[source] = markGroupsRead(this.notificationsBySource[source], readIds);
                        }
                        const recheck = revision !== this.unreadRevision;
                        this.unreadRevision++;
                        this.unreadCount = count;
                        if (recheck) void this.fetchUnreadCount();
                        return true;
                    } catch {
                        // The server may have committed the write before a connection failure.
                        // Do not optimistically hide unread items: reconcile from the server.
                        this.listRevision++;
                        void this.fetchUnreadCount(true);
                        return false;
                    }
                });
            },
            deleteNotification(notificationId) {
                return serializeWrite(this, async () => {
                    try {
                        await notificationsApi().with({ notification_id: notificationId }).delete('delete');
                        this.listRevision++;
                        for (const source of Object.keys(this.notificationsBySource)) {
                            this.notificationsBySource[source] = this.notificationsBySource[source].flatMap(group => {
                                const items = group.items.filter(item => item.id !== notificationId);
                                if (items.length === group.items.length) return [group];
                                if (!items.length) return [];
                                const unread = items.filter(item => !item.is_read).length;
                                const actors = new Set(items.map(item => item.actor?.id).filter(Boolean));
                                return [{ ...items[0], id: group.id, items, count: items.length, actor_count: actors.size, unread_count: unread, is_read: unread === 0 }];
                            });
                        }
                        void this.fetchUnreadCount(true);
                        return true;
                    } catch {
                        return false;
                    }
                });
            },
        },
    });
}
