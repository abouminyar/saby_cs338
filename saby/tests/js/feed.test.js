// One shared poll per device URL (the dashboard shows two widgets for one unit).
import test from 'node:test';
import assert from 'node:assert/strict';

import { createFeed, resetFeeds } from '../../resources/js/lib/feed.js';

function harness(results) {
    const fetched = [];
    const timers = [];
    const fetcher = async (url) => {
        fetched.push(url);
        const next = results.shift();
        if (next instanceof Error) throw next;
        return next;
    };
    const schedule = (ms, fn) => {
        const timer = { ms, fn, stopped: false };
        timers.push(timer);
        return () => { timer.stopped = true; };
    };
    return { fetched, timers, subscribe: createFeed(fetcher, schedule) };
}

const flush = () => new Promise((resolve) => setImmediate(resolve));

test.beforeEach(() => resetFeeds());

test('two subscribers to one URL share a single poller and fetch', async () => {
    const h = harness([{ n: 1 }, { n: 2 }]);
    const a = [];
    const b = [];

    h.subscribe('/live/devices/1', 3000, (r) => a.push(r.data));
    h.subscribe('/live/devices/1', 3000, (r) => b.push(r.data));
    await flush();

    assert.equal(h.fetched.length, 1);
    assert.equal(h.timers.filter((t) => !t.stopped).length, 1);
    assert.deepEqual(a, [{ n: 1 }]);
    assert.deepEqual(b, [{ n: 1 }]);

    await h.timers[0].fn();
    assert.deepEqual(a, [{ n: 1 }, { n: 2 }]);
    assert.deepEqual(b, [{ n: 1 }, { n: 2 }]);
});

test('a late subscriber immediately receives the last result', async () => {
    const h = harness([{ n: 1 }]);
    h.subscribe('/x', 3000, () => {});
    await flush();

    const seen = [];
    h.subscribe('/x', 3000, (r) => seen.push(r.data));
    assert.deepEqual(seen, [{ n: 1 }]);
});

test('the shortest requested interval wins', async () => {
    const h = harness([{}, {}]);
    h.subscribe('/x', 3000, () => {});
    h.subscribe('/x', 2000, () => {});
    await flush();

    const active = h.timers.filter((t) => !t.stopped);
    assert.equal(active.length, 1);
    assert.equal(active[0].ms, 2000);
});

test('errors keep the last data and are reported', async () => {
    const h = harness([{ ok: 1 }, new Error('offline')]);
    const seen = [];
    h.subscribe('/x', 3000, (r) => seen.push(r));
    await flush();
    await h.timers[0].fn();

    assert.deepEqual(seen[1].data, { ok: 1 });
    assert.equal(seen[1].error.message, 'offline');
});

test('the poller stops when the last subscriber leaves', async () => {
    const h = harness([{}]);
    const one = h.subscribe('/x', 3000, () => {});
    const two = h.subscribe('/x', 3000, () => {});
    await flush();

    one.unsubscribe();
    assert.equal(h.timers[0].stopped, false);
    two.unsubscribe();
    assert.equal(h.timers[0].stopped, true);
});
