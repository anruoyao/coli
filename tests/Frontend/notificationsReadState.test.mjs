import assert from 'node:assert/strict';
import test from 'node:test';
import { createPinia } from 'pinia';
import { createNotificationsStore } from '../../resources/js/spa/kernel/vue/components/notifications/notifications-store.js';

const count = raw => ({ raw, formatted: String(raw) });
const grouped = (...items) => [{
    id: items[0].id,
    items,
    count: items.length,
    unread_count: items.filter(item => !item.is_read).length,
    is_read: items.every(item => item.is_read),
}];
const item = (id, is_read = false) => ({ id, is_read });
const tick = () => new Promise(resolve => setImmediate(resolve));

function deferred() {
    let resolve;
    let reject;
    const promise = new Promise((res, rej) => {
        resolve = res;
        reject = rej;
    });
    return { promise, resolve, reject };
}

function harness() {
    const requests = [];
    const api = () => {
        let payload;
        const request = (method, path) => {
            const reply = deferred();
            requests.push({ method, path, payload, ...reply });
            return reply.promise;
        };
        return {
            patchTo: path => request('PATCH', path),
            getFrom: path => request('GET', path),
            with(data) { payload = data; return this; },
        };
    };
    const store = createNotificationsStore('test-notifications', api)(createPinia());
    return {
        store,
        requests,
        reply(index, data) { requests[index].resolve({ data: { data } }); },
    };
}

test('mark all sends one bodyless request and updates every loaded category only after success', async () => {
    const { store, requests, reply } = harness();
    store.unreadCount = count(405);
    store.notificationsBySource.all = grouped(item('post'), item('already-read', true));
    store.notificationsBySource.mentions = grouped(item('mention'));
    store.notificationsBySource.important = grouped(item('critical'));

    const first = store.markAllRead();
    const second = store.markAllRead();
    await tick();
    assert.deepEqual(requests.map(({ method, path, payload }) => [method, path, payload]), [['PATCH', 'read/all', undefined]]);
    assert.equal(store.markingAllRead, true);
    assert.equal(store.notificationsBySource.all[0].items[0].is_read, false);
    assert.deepEqual(store.unreadCount, count(405));

    reply(0, count(1)); // A new notification can arrive during the server operation.
    assert.equal(await first, true);
    assert.equal(await second, true);
    assert.equal(store.markingAllRead, false);
    assert.deepEqual(store.unreadCount, count(1));
    for (const [source, ids] of Object.entries({ all: ['post', 'already-read'], mentions: ['mention'], important: ['critical'] })) {
        assert.deepEqual(store.notificationsBySource[source], grouped(...ids.map(id => item(id, true))));
    }
});

test('in-flight list and badge responses cannot resurrect notifications read by a later write', async () => {
    const { store, requests, reply } = harness();
    store.notificationsBySource.all = grouped(item('old'));

    const list = store.fetchNotifications('all');
    await tick();
    const badge = store.fetchUnreadCount();
    const read = store.markAllRead();
    await tick();
    assert.deepEqual(requests.map(({ path }) => path), ['all', 'unread/count', 'read/all']);

    reply(2, count(0));
    assert.equal(await read, true);
    reply(0, grouped(item('old')));
    reply(1, count(20));
    await tick();
    assert.deepEqual(store.notificationsBySource.all, grouped(item('old', true)));
    assert.deepEqual(store.unreadCount, count(0));
    assert.equal(requests.length, 5);

    for (const [index, request] of requests.entries()) {
        if (index < 3) continue;
        reply(index, request.path === 'all' ? grouped(item('new'), item('old', true)) : count(1));
    }
    assert.equal(await list, true);
    await badge;
    assert.deepEqual(store.notificationsBySource.all, grouped(item('new'), item('old', true)));
    assert.deepEqual(store.unreadCount, count(1));
});

test('failed mark all preserves the last confirmed state and can be retried', async () => {
    const { store, requests, reply } = harness();
    store.notificationsBySource.mentions = grouped(item('mention'));
    store.unreadCount = count(10);
    const failed = store.markAllRead();
    await tick();
    requests[0].reject(new Error('offline'));
    assert.equal(await failed, false);
    assert.equal(store.markingAllRead, false);
    assert.deepEqual(store.notificationsBySource.mentions, grouped(item('mention')));
    const refresh = store.fetchUnreadCount();
    assert.equal(requests[1].path, 'unread/count');
    requests[1].reject(new Error('still offline'));
    await refresh;
    assert.deepEqual(store.unreadCount, count(10));

    const retry = store.markAllRead();
    await tick();
    assert.equal(requests[2].path, 'read/all');
    reply(2, count(0));
    assert.equal(await retry, true);
    assert.deepEqual(store.notificationsBySource.mentions, grouped(item('mention', true)));
    assert.deepEqual(store.unreadCount, count(0));
});

test('an unread invalidation during mark all rechecks the badge with the server', async () => {
    const { store, requests, reply } = harness();
    const read = store.markAllRead();
    await tick();
    const badge = store.fetchUnreadCount(true);
    reply(1, count(10));
    await badge;
    reply(0, count(0));
    assert.equal(await read, true);

    const reconciled = store.fetchUnreadCount();
    assert.deepEqual(requests.map(({ path }) => path), ['read/all', 'unread/count', 'unread/count']);
    reply(2, count(1));
    await reconciled;
    assert.deepEqual(store.unreadCount, count(1));
});

test('an unexpected response is not treated as a confirmed read', async () => {
    const { store, requests, reply } = harness();
    store.unreadCount = count(1);
    store.notificationsBySource.all = grouped(item('notification'));
    const read = store.markAllRead();
    await tick();
    reply(0, '<html>Unexpected response</html>');
    assert.equal(await read, false);
    assert.equal(requests[1].path, 'unread/count');
    const refresh = store.fetchUnreadCount();
    reply(1, null);
    await refresh;
    assert.deepEqual(store.notificationsBySource.all, grouped(item('notification')));
    assert.deepEqual(store.unreadCount, count(1));
});
